<?php

namespace App\Http\Controllers;

use App\Enums\BorrowingStatus;
use App\Enums\MemberStatus;
use App\Enums\ReservationStatus;
use App\Enums\UserRole;
use App\Http\Requests\StoreBorrowingRequest;
use App\Models\ActivityLog;
use App\Models\Book;
use App\Models\BookReservation;
use App\Models\Borrowing;
use App\Models\BorrowReturn;
use App\Models\LibrarySetting;
use App\Models\Member;
use App\Models\User;
use App\Notifications\LibraryActivityNotification;
use App\Services\DueDateReminderService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class BorrowingController extends Controller
{
    /**
     * Display a paginated listing of borrowing records.
     */
    public function index(Request $request, DueDateReminderService $reminderService): Response
    {
        $reminderService->sendAll();

        $search = trim((string) $request->string('search'));
        $status = (string) $request->string('status', 'all');
        $today = now()->toDateString();

        $borrowings = Borrowing::query()
            ->with(['book:id,title,isbn', 'member:id,name,member_code'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($q) use ($search): void {
                    $q->whereHas('book', function ($bookQuery) use ($search): void {
                        $bookQuery->where('title', 'like', "%{$search}%")
                            ->orWhere('isbn', 'like', "%{$search}%");
                    })->orWhereHas('member', function ($memberQuery) use ($search): void {
                        $memberQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('member_code', 'like', "%{$search}%");
                    });
                });
            })
            ->when($status === 'pending', fn ($query) => $query->where('status', BorrowingStatus::Pending))
            ->when($status === 'borrowed', fn ($query) => $query->where('status', BorrowingStatus::Borrowed))
            ->when($status === 'return_requested', fn ($query) => $query->where('status', BorrowingStatus::ReturnRequested))
            ->when($status === 'returned', fn ($query) => $query->where('status', BorrowingStatus::Returned))
            ->when($status === 'rejected', fn ($query) => $query->where('status', BorrowingStatus::Rejected))
            ->when($status === 'cancelled', fn ($query) => $query->where('status', BorrowingStatus::Cancelled))
            ->when($status === 'renewal_requested', fn ($query) => $query->where('renewal_status', 'requested'))
            ->when($status === 'unpaid_fines', fn ($query) => $query->where('status', BorrowingStatus::Returned)->where('fine_amount', '>', 0)->whereNull('fine_paid_at'))
            ->when($status === 'overdue', function ($query) use ($today): void {
                $query->whereIn('status', [BorrowingStatus::Borrowed, BorrowingStatus::ReturnRequested])
                    ->whereDate('due_at', '<', $today);
            })
            ->latest('id')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Borrowing $borrowing): array => [
                'id' => $borrowing->id,
                'book_id' => $borrowing->book_id,
                'book_title' => $borrowing->book?->title ?? $borrowing->book_title ?? 'Unknown Book',
                'book_isbn' => $borrowing->book?->isbn ?? '',
                'member_id' => $borrowing->member_id,
                'member_name' => $borrowing->member?->name ?? $borrowing->member_name ?? 'Unknown Member',
                'member_code' => $borrowing->member?->member_code ?? '',
                'borrowed_at' => $borrowing->borrowed_at->toDateString(),
                'due_at' => $borrowing->due_at->toDateString(),
                'return_requested_at' => $borrowing->return_requested_at?->toDateString(),
                'return_proof_url' => $borrowing->returnProofUrl(),
                'return_notes' => $borrowing->return_notes,
                'returned_at' => $borrowing->returned_at?->toDateString(),
                'status' => $borrowing->status->value,
                'is_overdue' => $borrowing->isOverdue(),
                'renewal_status' => $borrowing->renewal_status ?? 'none',
                'renewal_requested_due_at' => $borrowing->renewal_requested_due_at?->toDateString(),
                'renewal_reason' => $borrowing->renewal_reason,
                'renewal_count' => $borrowing->renewal_count ?? 0,
                'fine_amount' => (float) $borrowing->fine_amount,
                'fine_paid' => $borrowing->isFinePaid(),
                'fine_paid_at' => $borrowing->fine_paid_at?->format('Y-m-d h:i A'),
                'fine_payment_method' => $borrowing->fine_payment_method,
                'fine_payment_pending' => $borrowing->isFinePaymentPending(),
                'fine_receipt_number' => $borrowing->fine_receipt_number,
                'estimated_fine' => in_array($borrowing->status, [BorrowingStatus::Borrowed, BorrowingStatus::ReturnRequested], true)
                    ? $borrowing->calculateFine()
                    : (float) $borrowing->fine_amount,
                'notes' => $borrowing->notes,
                'decline_reason' => $borrowing->decline_reason,
                'renewal_decline_reason' => $borrowing->renewal_decline_reason,
            ]);

        $pendingBorrowsCount = Borrowing::where('status', BorrowingStatus::Pending)->count();
        $pendingReturnsCount = Borrowing::where('status', BorrowingStatus::ReturnRequested)->count();
        $pendingRenewalsCount = Borrowing::where('renewal_status', 'requested')->count();

        $availableBooks = Book::query()
            ->where('available_copies', '>', 0)
            ->orderBy('title')
            ->get(['id', 'title', 'isbn', 'available_copies']);

        $activeMembers = Member::query()
            ->where('status', MemberStatus::Active)
            ->orderBy('name')
            ->get(['id', 'name', 'member_code']);

        return Inertia::render('Borrowings/Index', [
            'borrowings' => $borrowings,
            'availableBooks' => $availableBooks,
            'activeMembers' => $activeMembers,
            'pendingBorrowsCount' => $pendingBorrowsCount,
            'pendingReturnsCount' => $pendingReturnsCount,
            'pendingRenewalsCount' => $pendingRenewalsCount,
            'dailyFineRate' => (float) LibrarySetting::current()['daily_fine_rate'],
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
        ]);
    }

    /**
     * Display the administrator fine payment tracking and receipt history page.
     */
    public function fines(Request $request, DueDateReminderService $reminderService): Response
    {
        $reminderService->sendAll();

        $status = (string) $request->string('status', 'all');
        $search = trim((string) $request->string('search'));
        $today = now()->toDateString();

        $baseQuery = Borrowing::query()
            ->with(['book:id,title,isbn', 'member:id,name,member_code', 'fineRecordedBy:id,name'])
            ->where(function ($query) use ($today): void {
                $query->where(function ($activeOverdue) use ($today): void {
                    $activeOverdue->whereIn('status', [BorrowingStatus::Borrowed, BorrowingStatus::ReturnRequested])
                        ->whereDate('due_at', '<', $today);
                })->orWhere(function ($returnedFine): void {
                    $returnedFine->where('status', BorrowingStatus::Returned)
                        ->where('fine_amount', '>', 0);
                });
            })
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($q) use ($search): void {
                    $q->where('book_title', 'like', "%{$search}%")
                        ->orWhere('member_name', 'like', "%{$search}%")
                        ->orWhere('fine_receipt_number', 'like', "%{$search}%");
                });
            });

        $dailyRate = (float) LibrarySetting::current()['daily_fine_rate'];

        $records = (clone $baseQuery)
            ->when($status === 'unpaid', fn ($q) => $q->whereNull('fine_paid_at')->where('status', BorrowingStatus::Returned))
            ->when($status === 'pending_verification', fn ($q) => $q->whereNull('fine_paid_at')->whereNotNull('fine_payment_submitted_at'))
            ->when($status === 'paid', fn ($q) => $q->whereNotNull('fine_paid_at'))
            ->when($status === 'accruing', function ($q) use ($today): void {
                $q->whereIn('status', [BorrowingStatus::Borrowed, BorrowingStatus::ReturnRequested])
                    ->whereDate('due_at', '<', $today);
            })
            ->latest('due_at')
            ->paginate(12)
            ->withQueryString()
            ->through(function (Borrowing $borrowing) use ($dailyRate): array {
                $isActive = in_array($borrowing->status, [BorrowingStatus::Borrowed, BorrowingStatus::ReturnRequested], true);
                $fine = $isActive ? $borrowing->calculateFine() : (float) $borrowing->fine_amount;
                $overdueDays = $isActive
                    ? $borrowing->overdueDays()
                    : ($dailyRate > 0 ? (int) round($fine / $dailyRate) : 0);

                return [
                    'id' => $borrowing->id,
                    'book_id' => $borrowing->book_id,
                    'book_title' => $borrowing->book?->title ?? $borrowing->book_title ?? 'Unknown Book',
                    'member_id' => $borrowing->member_id,
                    'member_name' => $borrowing->member?->name ?? $borrowing->member_name ?? 'Unknown Member',
                    'member_code' => $borrowing->member?->member_code ?? '',
                    'due_at' => $borrowing->due_at->toDateString(),
                    'returned_at' => $borrowing->returned_at?->toDateString(),
                    'status' => $borrowing->status->value,
                    'overdue_days' => $overdueDays,
                    'fine_amount' => $fine,
                    'is_accruing' => $isActive,
                    'fine_paid' => $borrowing->isFinePaid(),
                    'fine_paid_at' => $borrowing->fine_paid_at?->format('Y-m-d h:i A'),
                    'fine_payment_method' => $borrowing->fine_payment_method,
                    'fine_payment_proof_url' => $borrowing->finePaymentProofUrl(),
                    'fine_payment_reference' => $borrowing->fine_payment_reference,
                    'fine_payment_submitted_at' => $borrowing->fine_payment_submitted_at?->format('Y-m-d h:i A'),
                    'fine_payment_pending' => $borrowing->isFinePaymentPending(),
                    'fine_decline_reason' => $borrowing->fine_decline_reason,
                    'fine_receipt_number' => $borrowing->fine_receipt_number,
                    'recorded_by' => $borrowing->fineRecordedBy?->name,
                ];
            });

        $returnedFines = Borrowing::query()
            ->where('status', BorrowingStatus::Returned)
            ->where('fine_amount', '>', 0)
            ->get();

        $accruingTotal = round((float) Borrowing::query()
            ->whereIn('status', [BorrowingStatus::Borrowed, BorrowingStatus::ReturnRequested])
            ->whereDate('due_at', '<', $today)
            ->get()
            ->sum(fn (Borrowing $borrowing): float => $borrowing->calculateFine()), 2);

        return Inertia::render('Borrowings/Fines', [
            'fines' => $records,
            'summary' => [
                'unpaidRecordedTotal' => round((float) $returnedFines->whereNull('fine_paid_at')->sum('fine_amount'), 2),
                'paidTotal' => round((float) $returnedFines->whereNotNull('fine_paid_at')->sum('fine_amount'), 2),
                'accruingTotal' => $accruingTotal,
                'paidCount' => $returnedFines->whereNotNull('fine_paid_at')->count(),
                'pendingVerificationCount' => $returnedFines->whereNull('fine_paid_at')->whereNotNull('fine_payment_submitted_at')->count(),
            ],
            'filters' => [
                'status' => $status,
                'search' => $search,
            ],
        ]);
    }

    /**
     * Display a monthly calendar of borrowed books and their due dates.
     */
    public function calendar(Request $request): Response
    {
        $monthParam = (string) $request->string('month');
        if (preg_match('/^\d{4}-\d{2}$/', $monthParam) === 1) {
            $monthStart = Carbon::createFromFormat('Y-m', $monthParam)->startOfMonth();
        } else {
            $monthStart = now()->startOfMonth();
        }

        $monthEnd = $monthStart->copy()->endOfMonth();
        $today = now()->toDateString();

        $borrowings = Borrowing::query()
            ->with(['book:id,title,isbn', 'member:id,name,member_code'])
            ->where('status', '!=', BorrowingStatus::Rejected)
            ->where(function ($query) use ($monthStart, $monthEnd): void {
                $start = $monthStart->toDateString();
                $end = $monthEnd->toDateString();

                $query->whereBetween('borrowed_at', [$start, $end])
                    ->orWhereBetween('due_at', [$start, $end])
                    ->orWhere(function ($overlap) use ($start, $end): void {
                        $overlap->where('borrowed_at', '<=', $start)
                            ->where('due_at', '>=', $end);
                    });
            })
            ->orderBy('due_at')
            ->get()
            ->map(fn (Borrowing $borrowing): array => [
                'id' => $borrowing->id,
                'book_title' => $borrowing->book?->title ?? 'Unknown Book',
                'book_isbn' => $borrowing->book?->isbn ?? '',
                'member_name' => $borrowing->member?->name ?? 'Unknown Member',
                'member_code' => $borrowing->member?->member_code ?? '',
                'borrowed_at' => $borrowing->borrowed_at->toDateString(),
                'due_at' => $borrowing->due_at->toDateString(),
                'return_requested_at' => $borrowing->return_requested_at?->toDateString(),
                'return_proof_url' => $borrowing->returnProofUrl(),
                'return_notes' => $borrowing->return_notes,
                'returned_at' => $borrowing->returned_at?->toDateString(),
                'status' => $borrowing->status->value,
                'is_overdue' => $borrowing->isOverdue(),
                'notes' => $borrowing->notes,
                'estimated_fine' => in_array($borrowing->status, [BorrowingStatus::Borrowed, BorrowingStatus::ReturnRequested], true)
                    ? $borrowing->calculateFine()
                    : (float) $borrowing->fine_amount,
            ])
            ->values();

        $dueThisMonth = $borrowings
            ->filter(fn (array $item): bool => $item['due_at'] >= $monthStart->toDateString() && $item['due_at'] <= $monthEnd->toDateString())
            ->count();

        $borrowedThisMonth = $borrowings
            ->filter(fn (array $item): bool => $item['borrowed_at'] >= $monthStart->toDateString() && $item['borrowed_at'] <= $monthEnd->toDateString())
            ->count();

        $overdueCount = $borrowings
            ->filter(fn (array $item): bool => $item['is_overdue'])
            ->count();

        $pendingCount = $borrowings
            ->filter(fn (array $item): bool => in_array($item['status'], [BorrowingStatus::Pending->value, BorrowingStatus::ReturnRequested->value], true))
            ->count();

        return Inertia::render('Borrowings/Calendar', [
            'month' => $monthStart->format('Y-m'),
            'monthLabel' => $monthStart->format('F Y'),
            'prevMonth' => $monthStart->copy()->subMonth()->format('Y-m'),
            'nextMonth' => $monthStart->copy()->addMonth()->format('Y-m'),
            'today' => $today,
            'borrowings' => $borrowings,
            'summary' => [
                'dueThisMonth' => $dueThisMonth,
                'borrowedThisMonth' => $borrowedThisMonth,
                'overdueCount' => $overdueCount,
                'pendingCount' => $pendingCount,
            ],
        ]);
    }

    /**
     * Issue a book copy directly to an active library member as an administrator.
     */
    public function store(StoreBorrowingRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        /** @var Borrowing|null $createdBorrowing */
        $createdBorrowing = null;
        /** @var Book|null $borrowedBook */
        $borrowedBook = null;
        /** @var Member|null $borrowingMember */
        $borrowingMember = null;

        $settings = LibrarySetting::current();
        $maxActiveBorrowings = (int) $settings['max_active_borrowings'];

        DB::transaction(function () use ($validated, $maxActiveBorrowings, &$createdBorrowing, &$borrowedBook, &$borrowingMember): void {
            $book = Book::lockForUpdate()->findOrFail($validated['book_id']);
            $member = Member::with('user')->findOrFail($validated['member_id']);

            if (! $book->isAvailable()) {
                throw ValidationException::withMessages([
                    'book_id' => 'No available copies remain for the selected book.',
                ]);
            }

            if (! $book->canBeBorrowedBy($member)) {
                throw ValidationException::withMessages([
                    'book_id' => 'All available copies of this book are currently reserved by waitlisted or pending clients.',
                ]);
            }

            if (! $member->isActive()) {
                throw ValidationException::withMessages([
                    'member_id' => 'Suspended members cannot borrow books.',
                ]);
            }

            $unpaidFinesTotal = $member->unpaidFinesTotal();
            if ($unpaidFinesTotal > 0) {
                throw ValidationException::withMessages([
                    'member_id' => sprintf(
                        'Member has an unpaid fine balance of %s. Settle unpaid fines before issuing a new book.',
                        LibrarySetting::formatMoney($unpaidFinesTotal),
                    ),
                ]);
            }

            if ($member->activeLoansCount() >= $maxActiveBorrowings) {
                throw ValidationException::withMessages([
                    'member_id' => sprintf(
                        'Member has reached the maximum limit of %d active or pending borrowings.',
                        $maxActiveBorrowings,
                    ),
                ]);
            }

            $createdBorrowing = Borrowing::create([
                'book_id' => $book->id,
                'book_title' => $book->title,
                'member_id' => $member->id,
                'member_name' => $member->name,
                'borrowed_at' => $validated['borrowed_at'],
                'due_at' => $validated['due_at'],
                'status' => BorrowingStatus::Borrowed,
                'fine_amount' => 0,
                'notes' => $validated['notes'] ?? null,
            ]);

            BookReservation::query()
                ->where('book_id', $book->id)
                ->where('member_id', $member->id)
                ->whereIn('status', [ReservationStatus::Waiting, ReservationStatus::Notified])
                ->update([
                    'status' => ReservationStatus::Fulfilled,
                    'fulfilled_at' => now(),
                ]);

            $book->decrement('available_copies');
            $borrowedBook = $book;
            $borrowingMember = $member;
        });

        if ($createdBorrowing && $borrowedBook && $borrowingMember) {
            if ($borrowingMember->user) {
                $borrowingMember->user->notify(new LibraryActivityNotification(
                    type: 'borrow_confirmed',
                    title: 'Book Borrowed',
                    message: sprintf(
                        'A loan for "%s" was issued to you. Due on %s.',
                        $borrowedBook->title,
                        $createdBorrowing->due_at->toDateString(),
                    ),
                    actionUrl: '/client/borrowings',
                    borrowingId: $createdBorrowing->id,
                ));
            }

            $admins = User::where('role', UserRole::Admin)->get();
            Notification::send($admins, new LibraryActivityNotification(
                type: 'borrow_confirmed',
                title: 'New Book Borrowed',
                message: sprintf(
                    '%s (%s) borrowed "%s" (due %s).',
                    $borrowingMember->name,
                    $borrowingMember->member_code,
                    $borrowedBook->title,
                    $createdBorrowing->due_at->toDateString(),
                ),
                actionUrl: '/borrowings?status=borrowed',
                borrowingId: $createdBorrowing->id,
            ));

            ActivityLog::record(
                actor: $request->user(),
                action: 'borrow_issued',
                subjectType: 'Borrowing',
                subjectId: $createdBorrowing->id,
                subjectLabel: $borrowedBook->title,
                description: sprintf(
                    'Issued "%s" to %s (%s), due %s.',
                    $borrowedBook->title,
                    $borrowingMember->name,
                    $borrowingMember->member_code,
                    $createdBorrowing->due_at->toDateString(),
                ),
            );
        }

        return redirect()->route('borrowings.index')->with('success', 'Book issued to member.');
    }

    /**
     * Confirm a pending client borrow request and reserve a copy from inventory.
     */
    public function confirmBorrow(Request $request, Borrowing $borrowing): RedirectResponse
    {
        $errorMessage = null;
        /** @var Borrowing|null $confirmedBorrowing */
        $confirmedBorrowing = null;

        DB::transaction(function () use ($borrowing, &$errorMessage, &$confirmedBorrowing): void {
            $lockedBorrowing = Borrowing::with(['book:id,title,available_copies', 'member.user'])
                ->lockForUpdate()
                ->findOrFail($borrowing->id);

            if ($lockedBorrowing->status !== BorrowingStatus::Pending) {
                $errorMessage = 'Only pending borrow requests can be confirmed.';

                return;
            }

            $book = Book::lockForUpdate()->findOrFail($lockedBorrowing->book_id);
            if (! $book->isAvailable()) {
                $errorMessage = 'No available copies remain to fulfill this borrow request.';

                return;
            }

            $member = $lockedBorrowing->member;
            if (! $member?->isActive()) {
                $errorMessage = 'Cannot confirm borrow request for a suspended member.';

                return;
            }

            if (! $book->canBeBorrowedBy($member, $lockedBorrowing->id)) {
                $errorMessage = 'Available copies are currently reserved for a waitlisted member ahead in the queue.';

                return;
            }

            $unpaidFinesTotal = $member->unpaidFinesTotal();
            if ($unpaidFinesTotal > 0) {
                $errorMessage = sprintf(
                    'Member has an unpaid fine balance of %s. Fines must be paid before confirming this request.',
                    LibrarySetting::formatMoney($unpaidFinesTotal),
                );

                return;
            }

            $maxActiveBorrowings = (int) LibrarySetting::current()['max_active_borrowings'];
            $checkedOutCount = Borrowing::query()
                ->where('member_id', $member->id)
                ->whereIn('status', [BorrowingStatus::Borrowed, BorrowingStatus::ReturnRequested])
                ->count();

            if ($checkedOutCount >= $maxActiveBorrowings) {
                $errorMessage = sprintf(
                    'Member already holds the maximum %d checked-out books.',
                    $maxActiveBorrowings,
                );

                return;
            }

            $borrowedAt = $lockedBorrowing->borrowed_at->gte(now()->startOfDay())
                ? $lockedBorrowing->borrowed_at->toDateString()
                : now()->toDateString();

            $dueAt = $lockedBorrowing->due_at->gte(now()->parse($borrowedAt))
                ? $lockedBorrowing->due_at->toDateString()
                : now()->parse($borrowedAt)->addDays(14)->toDateString();

            $lockedBorrowing->update([
                'borrowed_at' => $borrowedAt,
                'due_at' => $dueAt,
                'status' => BorrowingStatus::Borrowed,
            ]);

            $book->decrement('available_copies');
            $confirmedBorrowing = $lockedBorrowing;
        });

        if ($errorMessage !== null) {
            return back()->with('error', $errorMessage);
        }

        if ($confirmedBorrowing) {
            $this->markAdminNotificationsRead('borrow_requested', $confirmedBorrowing->id);

            $bookTitle = $confirmedBorrowing->book?->title ?? 'your book';
            $clientUser = $confirmedBorrowing->member?->user;

            if ($clientUser) {
                $clientUser->notify(new LibraryActivityNotification(
                    type: 'borrow_confirmed',
                    title: 'Borrow Confirmed',
                    message: sprintf(
                        'Your borrow request for "%s" has been approved. Due on %s.',
                        $bookTitle,
                        $confirmedBorrowing->due_at->toDateString(),
                    ),
                    actionUrl: '/client/borrowings?status=borrowed',
                    borrowingId: $confirmedBorrowing->id,
                ));
            }

            ActivityLog::record(
                actor: $request->user(),
                action: 'borrow_confirmed',
                subjectType: 'Borrowing',
                subjectId: $confirmedBorrowing->id,
                subjectLabel: $bookTitle,
                description: sprintf(
                    'Approved borrow request for "%s" by %s (%s).',
                    $bookTitle,
                    $confirmedBorrowing->member?->name ?? 'Member',
                    $confirmedBorrowing->member?->member_code ?? '',
                ),
            );
        }

        return back()->with('success', 'Borrow request confirmed. Book checked out to member.');
    }

    /**
     * Decline a pending client borrow request.
     */
    public function rejectBorrow(Request $request, Borrowing $borrowing, DueDateReminderService $reminderService): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $reason = trim((string) ($validated['reason'] ?? ''));
        $errorMessage = null;
        /** @var Borrowing|null $rejectedBorrowing */
        $rejectedBorrowing = null;

        DB::transaction(function () use ($borrowing, $reason, &$errorMessage, &$rejectedBorrowing): void {
            $lockedBorrowing = Borrowing::with(['book:id,title,available_copies', 'member.user'])
                ->lockForUpdate()
                ->findOrFail($borrowing->id);

            if ($lockedBorrowing->status !== BorrowingStatus::Pending) {
                $errorMessage = 'Only pending borrow requests can be declined.';

                return;
            }

            $lockedBorrowing->update([
                'status' => BorrowingStatus::Rejected,
                'decline_reason' => $reason !== '' ? $reason : null,
            ]);

            $rejectedBorrowing = $lockedBorrowing;
        });

        if ($errorMessage !== null) {
            return back()->with('error', $errorMessage);
        }

        if ($rejectedBorrowing) {
            $this->markAdminNotificationsRead('borrow_requested', $rejectedBorrowing->id);

            $bookTitle = $rejectedBorrowing->book?->title ?? 'your book';
            $clientUser = $rejectedBorrowing->member?->user;

            if ($clientUser) {
                $message = $reason !== ''
                    ? sprintf('Your borrow request for "%s" was declined. Reason: %s', $bookTitle, $reason)
                    : sprintf('Your borrow request for "%s" was declined by the administrator.', $bookTitle);

                $clientUser->notify(new LibraryActivityNotification(
                    type: 'borrow_rejected',
                    title: 'Borrow Request Declined',
                    message: $message,
                    actionUrl: '/client/borrowings?status=rejected',
                    borrowingId: $rejectedBorrowing->id,
                ));
            }

            if ($rejectedBorrowing->book) {
                $reminderService->notifyNextWaitlistedMember($rejectedBorrowing->book->fresh());
            }

            ActivityLog::record(
                actor: $request->user(),
                action: 'borrow_rejected',
                subjectType: 'Borrowing',
                subjectId: $rejectedBorrowing->id,
                subjectLabel: $bookTitle,
                description: sprintf(
                    'Declined borrow request for "%s" (%s)%s.',
                    $bookTitle,
                    $rejectedBorrowing->member?->name ?? 'Member',
                    $reason !== '' ? ': '.$reason : '',
                ),
            );
        }

        return back()->with('success', 'Borrow request declined.');
    }

    /**
     * Approve a client-requested loan extension and extend the due date.
     */
    public function approveRenewal(Request $request, Borrowing $borrowing): RedirectResponse
    {
        $errorMessage = null;
        /** @var Borrowing|null $approvedBorrowing */
        $approvedBorrowing = null;

        DB::transaction(function () use ($borrowing, &$errorMessage, &$approvedBorrowing): void {
            $locked = Borrowing::with(['book:id,title', 'member.user'])
                ->lockForUpdate()
                ->findOrFail($borrowing->id);

            if ($locked->status !== BorrowingStatus::Borrowed || ($locked->renewal_status ?? 'none') !== 'requested' || ! $locked->renewal_requested_due_at) {
                $errorMessage = 'Only active borrowings with a pending renewal request can be approved.';

                return;
            }

            $locked->update([
                'due_at' => $locked->renewal_requested_due_at->toDateString(),
                'renewal_status' => 'approved',
                'renewal_decline_reason' => null,
                'renewal_count' => ($locked->renewal_count ?? 0) + 1,
                'due_reminder_sent_at' => null,
            ]);

            $approvedBorrowing = $locked;
        });

        if ($errorMessage !== null) {
            return back()->with('error', $errorMessage);
        }

        if ($approvedBorrowing) {
            $this->markAdminNotificationsRead('renewal_requested', $approvedBorrowing->id);

            $bookTitle = $approvedBorrowing->book?->title ?? $approvedBorrowing->book_title ?? 'your book';
            $clientUser = $approvedBorrowing->member?->user;

            if ($clientUser) {
                $clientUser->notify(new LibraryActivityNotification(
                    type: 'renewal_approved',
                    title: 'Loan Renewal Approved',
                    message: sprintf(
                        'Your renewal for "%s" was approved. New due date: %s.',
                        $bookTitle,
                        $approvedBorrowing->due_at->toDateString(),
                    ),
                    actionUrl: '/client/borrowings?status=borrowed',
                    borrowingId: $approvedBorrowing->id,
                ));
            }

            ActivityLog::record(
                actor: $request->user(),
                action: 'renewal_approved',
                subjectType: 'Borrowing',
                subjectId: $approvedBorrowing->id,
                subjectLabel: $bookTitle,
                description: sprintf(
                    'Approved loan extension for "%s" (%s) until %s.',
                    $bookTitle,
                    $approvedBorrowing->member?->name ?? 'Member',
                    $approvedBorrowing->due_at->toDateString(),
                ),
            );
        }

        return back()->with('success', 'Loan renewal approved and due date updated.');
    }

    /**
     * Decline a client-requested loan extension.
     */
    public function rejectRenewal(Request $request, Borrowing $borrowing): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $reason = trim((string) ($validated['reason'] ?? ''));
        $errorMessage = null;
        /** @var Borrowing|null $rejectedBorrowing */
        $rejectedBorrowing = null;

        DB::transaction(function () use ($borrowing, $reason, &$errorMessage, &$rejectedBorrowing): void {
            $locked = Borrowing::with(['book:id,title', 'member.user'])
                ->lockForUpdate()
                ->findOrFail($borrowing->id);

            if (($locked->renewal_status ?? 'none') !== 'requested') {
                $errorMessage = 'Only pending renewal requests can be declined.';

                return;
            }

            $locked->update([
                'renewal_status' => 'rejected',
                'renewal_decline_reason' => $reason !== '' ? $reason : null,
            ]);

            $rejectedBorrowing = $locked;
        });

        if ($errorMessage !== null) {
            return back()->with('error', $errorMessage);
        }

        if ($rejectedBorrowing) {
            $this->markAdminNotificationsRead('renewal_requested', $rejectedBorrowing->id);

            $bookTitle = $rejectedBorrowing->book?->title ?? $rejectedBorrowing->book_title ?? 'your book';
            $clientUser = $rejectedBorrowing->member?->user;

            if ($clientUser) {
                $message = $reason !== ''
                    ? sprintf('Your extension request for "%s" was declined. Reason: %s. Please return by %s.', $bookTitle, $reason, $rejectedBorrowing->due_at->toDateString())
                    : sprintf('Your extension request for "%s" was declined. Please return by %s.', $bookTitle, $rejectedBorrowing->due_at->toDateString());

                $clientUser->notify(new LibraryActivityNotification(
                    type: 'renewal_rejected',
                    title: 'Loan Renewal Declined',
                    message: $message,
                    actionUrl: '/client/borrowings?status=borrowed',
                    borrowingId: $rejectedBorrowing->id,
                ));
            }

            ActivityLog::record(
                actor: $request->user(),
                action: 'renewal_rejected',
                subjectType: 'Borrowing',
                subjectId: $rejectedBorrowing->id,
                subjectLabel: $bookTitle,
                description: sprintf(
                    'Declined loan extension for "%s" (%s)%s.',
                    $bookTitle,
                    $rejectedBorrowing->member?->name ?? 'Member',
                    $reason !== '' ? ': '.$reason : '',
                ),
            );
        }

        return back()->with('success', 'Loan renewal request declined.');
    }

    /**
     * Confirm a client-submitted book return and record any overdue fine.
     */
    public function returnBook(Request $request, Borrowing $borrowing, DueDateReminderService $reminderService): RedirectResponse
    {
        $fineApplied = 0.00;
        $errorMessage = null;
        /** @var Borrowing|null $confirmedBorrowing */
        $confirmedBorrowing = null;
        /** @var Book|null $restockedBook */
        $restockedBook = null;
        $confirmedByUserId = $request->user()?->id;

        DB::transaction(function () use ($borrowing, $confirmedByUserId, &$fineApplied, &$errorMessage, &$confirmedBorrowing, &$restockedBook): void {
            $lockedBorrowing = Borrowing::with(['book:id,title', 'member.user'])
                ->lockForUpdate()
                ->findOrFail($borrowing->id);

            if ($lockedBorrowing->status === BorrowingStatus::Returned) {
                $errorMessage = 'This borrowing has already been confirmed as returned.';

                return;
            }

            if ($lockedBorrowing->status !== BorrowingStatus::ReturnRequested) {
                $errorMessage = 'Client must submit a return request before the administrator can confirm it.';

                return;
            }

            $effectiveReturnDate = $lockedBorrowing->return_requested_at ?? now();
            $fineApplied = $lockedBorrowing->calculateFine($effectiveReturnDate);
            $returnedDate = now()->toDateString();

            $lockedBorrowing->update([
                'returned_at' => $returnedDate,
                'status' => BorrowingStatus::Returned,
                'fine_amount' => $fineApplied,
                'decline_reason' => null,
            ]);

            BorrowReturn::updateOrCreate(
                ['borrowing_id' => $lockedBorrowing->id],
                [
                    'book_id' => $lockedBorrowing->book_id,
                    'book_title' => $lockedBorrowing->book?->title ?? $lockedBorrowing->book_title,
                    'member_id' => $lockedBorrowing->member_id,
                    'member_name' => $lockedBorrowing->member?->name ?? $lockedBorrowing->member_name,
                    'requested_by_user_id' => $lockedBorrowing->member?->user_id,
                    'confirmed_by_user_id' => $confirmedByUserId,
                    'borrowed_at' => $lockedBorrowing->borrowed_at->toDateString(),
                    'due_at' => $lockedBorrowing->due_at->toDateString(),
                    'return_requested_at' => $lockedBorrowing->return_requested_at?->toDateString(),
                    'return_proof_image' => $lockedBorrowing->return_proof_image,
                    'return_notes' => $lockedBorrowing->return_notes,
                    'returned_at' => $returnedDate,
                    'status' => BorrowingStatus::Returned,
                    'overdue_days' => $lockedBorrowing->overdueDays($effectiveReturnDate),
                    'fine_amount' => $fineApplied,
                    'notes' => $lockedBorrowing->notes,
                ],
            );

            $book = Book::lockForUpdate()->findOrFail($lockedBorrowing->book_id);
            if ($book->available_copies < $book->total_copies) {
                $book->increment('available_copies');
            }

            $confirmedBorrowing = $lockedBorrowing;
            $restockedBook = $book->fresh();
        });

        if ($errorMessage !== null) {
            return back()->with('error', $errorMessage);
        }

        if ($confirmedBorrowing) {
            $this->markAdminNotificationsRead('return_requested', $confirmedBorrowing->id);

            $bookTitle = $confirmedBorrowing->book?->title ?? 'your book';
            $clientUser = $confirmedBorrowing->member?->user;

            if ($clientUser) {
                $clientMessage = $fineApplied > 0
                    ? sprintf('Your return for "%s" has been confirmed. Overdue fine: $%.2f.', $bookTitle, $fineApplied)
                    : sprintf('Your return for "%s" has been confirmed by the administrator.', $bookTitle);

                $clientUser->notify(new LibraryActivityNotification(
                    type: 'return_confirmed',
                    title: 'Return Confirmed',
                    message: $clientMessage,
                    actionUrl: '/client/borrowings?status=returned',
                    borrowingId: $confirmedBorrowing->id,
                ));
            }

            if ($restockedBook) {
                $reminderService->notifyNextWaitlistedMember($restockedBook);
            }

            ActivityLog::record(
                actor: $request->user(),
                action: 'return_confirmed',
                subjectType: 'Borrowing',
                subjectId: $confirmedBorrowing->id,
                subjectLabel: $bookTitle,
                description: sprintf(
                    'Confirmed return for "%s" (%s). Fine recorded: $%.2f.',
                    $bookTitle,
                    $confirmedBorrowing->member?->name ?? 'Member',
                    $fineApplied,
                ),
            );
        }

        $message = $fineApplied > 0
            ? sprintf('Return confirmed. Overdue fine recorded: $%.2f.', $fineApplied)
            : 'Return confirmed. Book is back in inventory.';

        return back()->with('success', $message);
    }

    /**
     * Decline a client-submitted return proof and revert the loan to active status.
     */
    public function rejectReturn(Request $request, Borrowing $borrowing): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $reason = trim((string) ($validated['reason'] ?? ''));
        $errorMessage = null;
        /** @var Borrowing|null $revertedBorrowing */
        $revertedBorrowing = null;

        DB::transaction(function () use ($borrowing, $reason, &$errorMessage, &$revertedBorrowing): void {
            $locked = Borrowing::with(['book:id,title', 'member.user'])
                ->lockForUpdate()
                ->findOrFail($borrowing->id);

            if ($locked->status !== BorrowingStatus::ReturnRequested) {
                $errorMessage = 'Only pending return requests can be declined.';

                return;
            }

            if ($locked->return_proof_image) {
                Storage::disk('public')->delete($locked->return_proof_image);
            }

            BorrowReturn::query()
                ->where('borrowing_id', $locked->id)
                ->where('status', BorrowingStatus::ReturnRequested)
                ->delete();

            $locked->update([
                'status' => BorrowingStatus::Borrowed,
                'return_requested_at' => null,
                'return_proof_image' => null,
                'return_notes' => null,
                'decline_reason' => $reason !== '' ? $reason : null,
            ]);

            $revertedBorrowing = $locked;
        });

        if ($errorMessage !== null) {
            return back()->with('error', $errorMessage);
        }

        if ($revertedBorrowing) {
            $this->markAdminNotificationsRead('return_requested', $revertedBorrowing->id);

            $bookTitle = $revertedBorrowing->book?->title ?? $revertedBorrowing->book_title ?? 'your book';
            $clientUser = $revertedBorrowing->member?->user;

            if ($clientUser) {
                $msg = $reason !== ''
                    ? sprintf('Your return proof for "%s" was declined (%s). Please upload a clearer photo.', $bookTitle, $reason)
                    : sprintf('Your return proof for "%s" was declined by the administrator. Please submit a clearer return photo.', $bookTitle);

                $clientUser->notify(new LibraryActivityNotification(
                    type: 'return_rejected',
                    title: 'Return Proof Declined',
                    message: $msg,
                    actionUrl: '/client/borrowings?status=borrowed',
                    borrowingId: $revertedBorrowing->id,
                ));
            }

            ActivityLog::record(
                actor: $request->user(),
                action: 'return_rejected',
                subjectType: 'Borrowing',
                subjectId: $revertedBorrowing->id,
                subjectLabel: $bookTitle,
                description: sprintf(
                    'Declined return proof for "%s" (%s)%s.',
                    $bookTitle,
                    $revertedBorrowing->member?->name ?? 'Member',
                    $reason !== '' ? ': '.$reason : '',
                ),
            );
        }

        return back()->with('success', 'Return proof declined. Client has been notified to re-upload proof.');
    }

    /**
     * Mark a returned borrowing's overdue fine as paid and generate a receipt number.
     */
    public function markFinePaid(Request $request, Borrowing $borrowing): RedirectResponse
    {
        $validated = $request->validate([
            'payment_method' => ['nullable', 'string', 'max:64'],
        ]);

        if ($borrowing->status !== BorrowingStatus::Returned || (float) $borrowing->fine_amount <= 0) {
            return back()->with('error', 'Only returned borrowings with an overdue fine balance can be marked as paid.');
        }

        if ($borrowing->isFinePaid()) {
            return back()->with('error', 'This fine has already been marked as paid.');
        }

        if (! $borrowing->isFinePaymentPending()) {
            return back()->with('error', 'Client must submit a payment before this fine can be marked as paid.');
        }

        $clientPaymentMethod = trim((string) ($borrowing->fine_payment_method ?? ''));
        $requestedPaymentMethod = trim((string) ($validated['payment_method'] ?? ''));
        $paymentMethod = $clientPaymentMethod !== ''
            ? $clientPaymentMethod
            : ($requestedPaymentMethod !== '' ? $requestedPaymentMethod : 'Cash');
        $receiptNumber = sprintf('RCPT-%s-%04d', now()->format('Ymd'), $borrowing->id);
        $paidAt = now();

        DB::transaction(function () use ($borrowing, $request, $paymentMethod, $receiptNumber, $paidAt): void {
            $borrowing->update([
                'fine_paid_at' => $paidAt,
                'fine_payment_method' => $paymentMethod !== '' ? $paymentMethod : 'Cash',
                'fine_receipt_number' => $receiptNumber,
                'fine_decline_reason' => null,
                'fine_recorded_by_user_id' => $request->user()?->id,
            ]);

            BorrowReturn::query()
                ->where('borrowing_id', $borrowing->id)
                ->update([
                    'fine_paid_at' => $paidAt,
                    'fine_receipt_number' => $receiptNumber,
                ]);
        });

        $this->markAdminNotificationsRead('fine_payment_submitted', $borrowing->id);

        $borrowing->load(['book:id,title', 'member.user']);
        $bookTitle = $borrowing->book?->title ?? $borrowing->book_title ?? 'Book';
        $formattedAmount = LibrarySetting::formatMoney((float) $borrowing->fine_amount);
        $clientUser = $borrowing->member?->user;

        if ($clientUser) {
            $clientUser->notify(new LibraryActivityNotification(
                type: 'fine_paid',
                title: 'Fine Payment Confirmed',
                message: sprintf(
                    'Payment of %s for "%s" has been confirmed (Receipt %s).',
                    $formattedAmount,
                    $bookTitle,
                    $receiptNumber,
                ),
                actionUrl: '/client/fines?status=paid',
                borrowingId: $borrowing->id,
            ));
        }

        ActivityLog::record(
            actor: $request->user(),
            action: 'fine_paid',
            subjectType: 'Borrowing',
            subjectId: $borrowing->id,
            subjectLabel: $bookTitle,
            description: sprintf(
                'Marked fine of %s paid (%s, Receipt %s) for %s.',
                $formattedAmount,
                $paymentMethod !== '' ? $paymentMethod : 'Cash',
                $receiptNumber,
                $borrowing->member?->name ?? $borrowing->member_name ?? 'Member',
            ),
            metadata: ['receipt_number' => $receiptNumber, 'payment_method' => $paymentMethod],
        );

        return back()->with('success', sprintf('Fine marked as Paid (Receipt %s).', $receiptNumber));
    }

    /**
     * Decline a client-submitted fine payment receipt with an explanation.
     */
    public function rejectFinePayment(Request $request, Borrowing $borrowing): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        if ($borrowing->isFinePaid() || $borrowing->fine_payment_submitted_at === null) {
            return back()->with('error', 'Only pending fine payment receipts can be declined.');
        }

        $reason = trim((string) ($validated['reason'] ?? ''));
        $hadProof = (bool) $borrowing->fine_payment_proof_image;

        DB::transaction(function () use ($borrowing, $reason): void {
            if ($borrowing->fine_payment_proof_image) {
                Storage::disk('public')->delete($borrowing->fine_payment_proof_image);
            }

            $borrowing->update([
                'fine_payment_method' => null,
                'fine_payment_proof_image' => null,
                'fine_payment_reference' => null,
                'fine_payment_submitted_at' => null,
                'fine_decline_reason' => $reason !== '' ? $reason : null,
            ]);
        });

        $this->markAdminNotificationsRead('fine_payment_submitted', $borrowing->id);

        $borrowing->load(['book:id,title', 'member.user']);
        $bookTitle = $borrowing->book?->title ?? $borrowing->book_title ?? 'Book';
        $clientUser = $borrowing->member?->user;

        if ($clientUser) {
            if ($hadProof) {
                $message = $reason !== ''
                    ? sprintf('Your payment receipt for "%s" was declined. Reason: %s', $bookTitle, $reason)
                    : sprintf('Your payment receipt for "%s" was declined by the administrator. Please upload a valid receipt.', $bookTitle);
            } else {
                $message = $reason !== ''
                    ? sprintf('Your Cash payment submission for "%s" was declined. Reason: %s', $bookTitle, $reason)
                    : sprintf('Your Cash payment submission for "%s" was declined by the administrator. Please settle your fine at the library desk.', $bookTitle);
            }

            $clientUser->notify(new LibraryActivityNotification(
                type: 'fine_payment_rejected',
                title: $hadProof ? 'Payment Receipt Declined' : 'Cash Payment Declined',
                message: $message,
                actionUrl: '/client/fines?status=unpaid',
                borrowingId: $borrowing->id,
            ));
        }

        ActivityLog::record(
            actor: $request->user(),
            action: 'fine_payment_rejected',
            subjectType: 'Borrowing',
            subjectId: $borrowing->id,
            subjectLabel: $bookTitle,
            description: sprintf(
                'Declined fine payment%s for "%s" (%s)%s.',
                $hadProof ? ' receipt' : '',
                $bookTitle,
                $borrowing->member?->name ?? $borrowing->member_name ?? 'Member',
                $reason !== '' ? ': '.$reason : '',
            ),
        );

        return back()->with(
            'success',
            $hadProof ? 'Payment receipt declined. Client has been notified.' : 'Cash payment declined. Client has been notified.',
        );
    }

    /**
     * Revert a paid fine back to unpaid status.
     */
    public function markFineUnpaid(Request $request, Borrowing $borrowing): RedirectResponse
    {
        if (! $borrowing->isFinePaid()) {
            return back()->with('error', 'This fine is currently marked as unpaid.');
        }

        $previousReceipt = $borrowing->fine_receipt_number;

        DB::transaction(function () use ($borrowing): void {
            if ($borrowing->fine_payment_proof_image) {
                Storage::disk('public')->delete($borrowing->fine_payment_proof_image);
            }

            $borrowing->update([
                'fine_paid_at' => null,
                'fine_payment_method' => null,
                'fine_payment_proof_image' => null,
                'fine_payment_reference' => null,
                'fine_payment_submitted_at' => null,
                'fine_decline_reason' => null,
                'fine_receipt_number' => null,
                'fine_recorded_by_user_id' => null,
            ]);

            BorrowReturn::query()
                ->where('borrowing_id', $borrowing->id)
                ->update([
                    'fine_paid_at' => null,
                    'fine_receipt_number' => null,
                ]);
        });

        $borrowing->load('book:id,title', 'member:id,name');
        $bookTitle = $borrowing->book?->title ?? $borrowing->book_title ?? 'Book';

        ActivityLog::record(
            actor: $request->user(),
            action: 'fine_unpaid',
            subjectType: 'Borrowing',
            subjectId: $borrowing->id,
            subjectLabel: $bookTitle,
            description: sprintf(
                'Reverted fine payment (previous receipt %s) for %s to unpaid.',
                $previousReceipt ?? 'N/A',
                $borrowing->member?->name ?? $borrowing->member_name ?? 'Member',
            ),
        );

        return back()->with('success', 'Fine payment status reverted to Unpaid.');
    }

    /**
     * Generate a printable PDF payment receipt for a settled overdue fine.
     */
    public function receiptPdf(Request $request, Borrowing $borrowing): HttpResponse
    {
        $user = $request->user();
        $member = $user?->member;

        if (! $user?->isAdmin() && (! $member || $borrowing->member_id !== $member->id)) {
            abort(403, 'You are not authorized to view this fine receipt.');
        }

        if (! $borrowing->isFinePaid()) {
            abort(404, 'Fine payment receipt is not available until the fine is paid.');
        }

        $borrowing->load(['book:id,title,author,isbn', 'member:id,name,member_code,email', 'fineRecordedBy:id,name']);

        $logoPath = resource_path('images/magellan-logo-full.png');
        $logoDataUri = is_file($logoPath)
            ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($logoPath))
            : null;

        $pdf = Pdf::loadView('reports.receipt', [
            'borrowing' => $borrowing,
            'currencySymbol' => (string) LibrarySetting::current()['currency_symbol'],
            'logoDataUri' => $logoDataUri,
        ])->setPaper('a4', 'portrait');

        $filename = sprintf('%s.pdf', $borrowing->fine_receipt_number ?? 'fine-receipt-'.$borrowing->id);

        if ((string) $request->string('disposition') === 'inline') {
            return $pdf->stream($filename);
        }

        return $pdf->download($filename);
    }

    /**
     * Display the administrator waitlist & book reservations queue.
     */
    public function reservations(Request $request): Response
    {
        $status = (string) $request->string('status', 'all');
        $search = trim((string) $request->string('search'));

        $reservations = BookReservation::query()
            ->with(['book:id,title,isbn,available_copies,total_copies', 'member:id,name,member_code,email'])
            ->when(in_array($status, ['waiting', 'notified', 'fulfilled', 'cancelled'], true), fn ($q) => $q->where('status', $status))
            ->when($search !== '', function ($q) use ($search): void {
                $q->whereHas('book', fn ($bq) => $bq->where('title', 'like', "%{$search}%")->orWhere('isbn', 'like', "%{$search}%"))
                    ->orWhereHas('member', fn ($mq) => $mq->where('name', 'like', "%{$search}%")->orWhere('member_code', 'like', "%{$search}%"));
            })
            ->latest('id')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (BookReservation $reservation): array => [
                'id' => $reservation->id,
                'book_id' => $reservation->book_id,
                'book_title' => $reservation->book?->title ?? 'Unknown Book',
                'book_isbn' => $reservation->book?->isbn ?? '',
                'available_copies' => $reservation->book?->available_copies ?? 0,
                'total_copies' => $reservation->book?->total_copies ?? 0,
                'member_id' => $reservation->member_id,
                'member_name' => $reservation->member?->name ?? 'Unknown Member',
                'member_code' => $reservation->member?->member_code ?? '',
                'status' => $reservation->status->value,
                'notified_at' => $reservation->notified_at?->toDateString(),
                'fulfilled_at' => $reservation->fulfilled_at?->toDateString(),
                'cancelled_at' => $reservation->cancelled_at?->toDateString(),
                'created_at' => $reservation->created_at?->toDateString() ?? '',
            ]);

        return Inertia::render('Borrowings/Reservations', [
            'reservations' => $reservations,
            'summary' => [
                'waitingCount' => BookReservation::where('status', ReservationStatus::Waiting)->count(),
                'notifiedCount' => BookReservation::where('status', ReservationStatus::Notified)->count(),
                'fulfilledCount' => BookReservation::where('status', ReservationStatus::Fulfilled)->count(),
            ],
            'filters' => [
                'status' => $status,
                'search' => $search,
            ],
        ]);
    }

    /**
     * Notify a waitlisted member manually when copies are available.
     */
    public function notifyReservation(Request $request, BookReservation $reservation): RedirectResponse
    {
        $reservation->load(['book:id,title,available_copies', 'member.user']);

        if (! $reservation->book || $reservation->book->available_copies <= 0) {
            return back()->with('error', 'Book has no available copies yet to notify this member.');
        }

        if (! in_array($reservation->status, [ReservationStatus::Waiting, ReservationStatus::Notified], true)) {
            return back()->with('error', 'Only waiting reservations can be notified.');
        }

        $reservation->update([
            'status' => ReservationStatus::Notified,
            'notified_at' => now(),
        ]);

        $clientUser = $reservation->member?->user ?? $reservation->user;
        if ($clientUser) {
            $clientUser->notify(new LibraryActivityNotification(
                type: 'reservation_available',
                title: 'Reserved Book Available',
                message: sprintf('Good news! "%s" is available now. Please borrow it from the catalog.', $reservation->book->title),
                actionUrl: '/client/books/'.$reservation->book->id,
                sendEmail: true,
            ));
        }

        ActivityLog::record(
            actor: $request->user(),
            action: 'reservation_notified',
            subjectType: 'Reservation',
            subjectId: $reservation->id,
            subjectLabel: $reservation->book->title,
            description: sprintf('Notified %s (%s) that "%s" is available.', $reservation->member?->name ?? 'Member', $reservation->member?->member_code ?? '', $reservation->book->title),
        );

        return back()->with('success', 'Waitlisted member notified of availability.');
    }

    /**
     * Cancel a reservation from the administrator waitlist queue.
     */
    public function cancelReservation(Request $request, BookReservation $reservation, DueDateReminderService $reminderService): RedirectResponse
    {
        if (! in_array($reservation->status, [ReservationStatus::Waiting, ReservationStatus::Notified], true)) {
            return back()->with('error', 'This reservation is already finalized.');
        }

        $reservation->load(['book:id,title,available_copies', 'member:id,name,member_code']);

        $reservation->update([
            'status' => ReservationStatus::Cancelled,
            'cancelled_at' => now(),
        ]);

        if ($reservation->book) {
            $reminderService->notifyNextWaitlistedMember($reservation->book->fresh());
        }

        ActivityLog::record(
            actor: $request->user(),
            action: 'reservation_cancelled',
            subjectType: 'Reservation',
            subjectId: $reservation->id,
            subjectLabel: $reservation->book?->title ?? 'Book',
            description: sprintf('Cancelled reservation for "%s" (%s).', $reservation->book?->title ?? 'Book', $reservation->member?->name ?? 'Member'),
        );

        return back()->with('success', 'Reservation cancelled.');
    }

    /**
     * Mark matching unread admin notifications for a borrowing as read.
     */
    private function markAdminNotificationsRead(string $type, int $borrowingId): void
    {
        DatabaseNotification::query()
            ->whereNull('read_at')
            ->where('notifiable_type', User::class)
            ->whereIn('notifiable_id', User::where('role', UserRole::Admin)->select('id'))
            ->where('data->type', $type)
            ->where('data->borrowing_id', $borrowingId)
            ->update(['read_at' => now()]);
    }
}
