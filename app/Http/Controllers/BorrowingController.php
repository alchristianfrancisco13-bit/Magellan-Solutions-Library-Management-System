<?php

namespace App\Http\Controllers;

use App\Enums\BorrowingStatus;
use App\Enums\MemberStatus;
use App\Enums\UserRole;
use App\Http\Requests\StoreBorrowingRequest;
use App\Models\Book;
use App\Models\Borrowing;
use App\Models\BorrowReturn;
use App\Models\Member;
use App\Models\User;
use App\Notifications\LibraryActivityNotification;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class BorrowingController extends Controller
{
    /**
     * Display a paginated listing of borrowing records.
     */
    public function index(Request $request): Response
    {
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
                'book_title' => $borrowing->book?->title ?? 'Unknown Book',
                'book_isbn' => $borrowing->book?->isbn ?? '',
                'member_id' => $borrowing->member_id,
                'member_name' => $borrowing->member?->name ?? 'Unknown Member',
                'member_code' => $borrowing->member?->member_code ?? '',
                'borrowed_at' => $borrowing->borrowed_at->toDateString(),
                'due_at' => $borrowing->due_at->toDateString(),
                'return_requested_at' => $borrowing->return_requested_at?->toDateString(),
                'returned_at' => $borrowing->returned_at?->toDateString(),
                'status' => $borrowing->status->value,
                'is_overdue' => $borrowing->isOverdue(),
                'fine_amount' => (float) $borrowing->fine_amount,
                'estimated_fine' => in_array($borrowing->status, [BorrowingStatus::Borrowed, BorrowingStatus::ReturnRequested], true)
                    ? $borrowing->calculateFine()
                    : (float) $borrowing->fine_amount,
                'notes' => $borrowing->notes,
            ]);

        $pendingBorrowsCount = Borrowing::where('status', BorrowingStatus::Pending)->count();
        $pendingReturnsCount = Borrowing::where('status', BorrowingStatus::ReturnRequested)->count();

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
            'dailyFineRate' => Borrowing::DAILY_FINE_RATE,
            'filters' => [
                'search' => $search,
                'status' => $status,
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

        DB::transaction(function () use ($validated, &$createdBorrowing, &$borrowedBook, &$borrowingMember): void {
            $book = Book::lockForUpdate()->findOrFail($validated['book_id']);
            $member = Member::with('user')->findOrFail($validated['member_id']);

            if (! $book->isAvailable()) {
                throw ValidationException::withMessages([
                    'book_id' => 'No available copies remain for the selected book.',
                ]);
            }

            if (! $member->isActive()) {
                throw ValidationException::withMessages([
                    'member_id' => 'Suspended members cannot borrow books.',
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
        }

        return redirect()->route('borrowings.index')->with('success', 'Book issued to member.');
    }

    /**
     * Confirm a pending client borrow request and reserve a copy from inventory.
     */
    public function confirmBorrow(Borrowing $borrowing): RedirectResponse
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

            if (! $lockedBorrowing->member?->isActive()) {
                $errorMessage = 'Cannot confirm borrow request for a suspended member.';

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
        }

        return back()->with('success', 'Borrow request confirmed. Book checked out to member.');
    }

    /**
     * Decline a pending client borrow request.
     */
    public function rejectBorrow(Borrowing $borrowing): RedirectResponse
    {
        $errorMessage = null;
        /** @var Borrowing|null $rejectedBorrowing */
        $rejectedBorrowing = null;

        DB::transaction(function () use ($borrowing, &$errorMessage, &$rejectedBorrowing): void {
            $lockedBorrowing = Borrowing::with(['book:id,title', 'member.user'])
                ->lockForUpdate()
                ->findOrFail($borrowing->id);

            if ($lockedBorrowing->status !== BorrowingStatus::Pending) {
                $errorMessage = 'Only pending borrow requests can be declined.';

                return;
            }

            $lockedBorrowing->update([
                'status' => BorrowingStatus::Rejected,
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
                $clientUser->notify(new LibraryActivityNotification(
                    type: 'borrow_rejected',
                    title: 'Borrow Request Declined',
                    message: sprintf(
                        'Your borrow request for "%s" was declined by the administrator.',
                        $bookTitle,
                    ),
                    actionUrl: '/client/borrowings',
                    borrowingId: $rejectedBorrowing->id,
                ));
            }
        }

        return back()->with('success', 'Borrow request declined.');
    }

    /**
     * Confirm a client-submitted book return and record any overdue fine.
     */
    public function returnBook(Request $request, Borrowing $borrowing): RedirectResponse
    {
        $fineApplied = 0.00;
        $errorMessage = null;
        /** @var Borrowing|null $confirmedBorrowing */
        $confirmedBorrowing = null;
        $confirmedByUserId = $request->user()?->id;

        DB::transaction(function () use ($borrowing, $confirmedByUserId, &$fineApplied, &$errorMessage, &$confirmedBorrowing): void {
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
        }

        $message = $fineApplied > 0
            ? sprintf('Return confirmed. Overdue fine recorded: $%.2f.', $fineApplied)
            : 'Return confirmed. Book is back in inventory.';

        return back()->with('success', $message);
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
