<?php

namespace App\Http\Controllers;

use App\Enums\BorrowingStatus;
use App\Enums\ReservationStatus;
use App\Enums\UserRole;
use App\Models\Book;
use App\Models\BookReservation;
use App\Models\BookReview;
use App\Models\BookWishlist;
use App\Models\Borrowing;
use App\Models\BorrowReturn;
use App\Models\Category;
use App\Models\LibrarySetting;
use App\Models\Member;
use App\Models\User;
use App\Notifications\LibraryActivityNotification;
use App\Services\DueDateReminderService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;
use Inertia\Response;

class ClientPortalController extends Controller
{
    /**
     * Display the library catalog for the logged-in client.
     */
    public function catalog(Request $request, DueDateReminderService $reminderService): Response
    {
        $member = $request->user()?->member;
        $reminderService->sendForMember($member);

        $search = trim((string) $request->string('search'));
        $categoryId = $request->integer('category_id') ?: null;
        $availability = (string) $request->string('availability', 'all');

        $books = Book::query()
            ->with('category:id,name')
            ->withCount('reviews')
            ->withAvg('reviews', 'rating')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($q) use ($search): void {
                    $q->where('title', 'like', "%{$search}%")
                        ->orWhere('author', 'like', "%{$search}%")
                        ->orWhere('isbn', 'like', "%{$search}%");
                });
            })
            ->when($categoryId !== null, fn ($query) => $query->where('category_id', $categoryId))
            ->when($availability === 'available', fn ($query) => $query->where('available_copies', '>', 0))
            ->orderBy('title')
            ->paginate(9)
            ->withQueryString()
            ->through(fn (Book $book): array => [
                'id' => $book->id,
                'category_name' => $book->category?->name,
                'isbn' => $book->isbn,
                'title' => $book->title,
                'author' => $book->author,
                'publisher' => $book->publisher,
                'published_year' => $book->published_year,
                'shelf_location' => $book->shelf_location,
                'total_copies' => $book->total_copies,
                'available_copies' => $book->available_copies,
                'description' => $book->description,
                'cover_image_url' => $book->coverImageUrl(),
                'reviews_count' => $book->reviews_count,
                'average_rating' => $book->reviews_avg_rating !== null ? round((float) $book->reviews_avg_rating, 1) : null,
            ]);

        $categories = Category::query()
            ->orderBy('name')
            ->get(['id', 'name']);

        $pendingBookIds = $member
            ? $member->borrowings()
                ->where('status', BorrowingStatus::Pending)
                ->pluck('book_id')
                ->all()
            : [];

        $activeBookIds = $member
            ? $member->borrowings()
                ->whereIn('status', [BorrowingStatus::Borrowed, BorrowingStatus::ReturnRequested])
                ->pluck('book_id')
                ->all()
            : [];

        $wishlistBookIds = $member
            ? $member->wishlists()->pluck('book_id')->all()
            : [];

        $reservedBookIds = $member
            ? $member->reservations()
                ->whereIn('status', [ReservationStatus::Waiting, ReservationStatus::Notified])
                ->pluck('book_id')
                ->all()
            : [];

        return Inertia::render('Client/Catalog', [
            'books' => $books,
            'categories' => $categories,
            'pendingBookIds' => $pendingBookIds,
            'activeBookIds' => $activeBookIds,
            'wishlistBookIds' => $wishlistBookIds,
            'reservedBookIds' => $reservedBookIds,
            'borrowEligibility' => $this->buildBorrowEligibility($member),
            'dailyFineRate' => Borrowing::DAILY_FINE_RATE,
            'filters' => [
                'search' => $search,
                'category_id' => $categoryId ? (string) $categoryId : '',
                'availability' => $availability,
            ],
        ]);
    }

    /**
     * Display full details, reviews, waitlist, and wishlist status for a single book.
     */
    public function show(Request $request, Book $book): Response
    {
        $book->load('category:id,name');

        $member = $request->user()?->member;

        $existingLoanStatus = $member
            ? $member->borrowings()
                ->where('book_id', $book->id)
                ->whereIn('status', [
                    BorrowingStatus::Pending,
                    BorrowingStatus::Borrowed,
                    BorrowingStatus::ReturnRequested,
                ])
                ->value('status')
            : null;

        $isWishlisted = $member
            ? $member->wishlists()->where('book_id', $book->id)->exists()
            : false;

        /** @var BookReservation|null $myReservation */
        $myReservation = $member
            ? $member->reservations()
                ->where('book_id', $book->id)
                ->whereIn('status', [ReservationStatus::Waiting, ReservationStatus::Notified])
                ->latest('id')
                ->first()
            : null;

        $queuePosition = null;
        if ($myReservation && $myReservation->status === ReservationStatus::Waiting) {
            $queuePosition = BookReservation::query()
                ->where('book_id', $book->id)
                ->where('status', ReservationStatus::Waiting)
                ->where('id', '<=', $myReservation->id)
                ->count();
        }

        $waitlistCount = BookReservation::query()
            ->where('book_id', $book->id)
            ->whereIn('status', [ReservationStatus::Waiting, ReservationStatus::Notified])
            ->count();

        $reviews = $book->reviews()
            ->with('member:id,name')
            ->latest('id')
            ->get()
            ->map(fn (BookReview $review): array => [
                'id' => $review->id,
                'member_name' => $review->member?->name ?? 'Library Member',
                'rating' => $review->rating,
                'comment' => $review->comment,
                'is_own' => $member !== null && $review->member_id === $member->id,
                'created_at' => $review->created_at?->toDateString() ?? '',
            ]);

        /** @var BookReview|null $ownReview */
        $ownReview = $member
            ? $book->reviews()->where('member_id', $member->id)->first()
            : null;

        return Inertia::render('Client/BookShow', [
            'book' => [
                'id' => $book->id,
                'category_name' => $book->category?->name,
                'isbn' => $book->isbn,
                'title' => $book->title,
                'author' => $book->author,
                'publisher' => $book->publisher,
                'published_year' => $book->published_year,
                'shelf_location' => $book->shelf_location,
                'total_copies' => $book->total_copies,
                'available_copies' => $book->available_copies,
                'description' => $book->description,
                'cover_image_url' => $book->coverImageUrl(),
            ],
            'existingLoanStatus' => $existingLoanStatus instanceof BorrowingStatus
                ? $existingLoanStatus->value
                : $existingLoanStatus,
            'isWishlisted' => $isWishlisted,
            'myReservation' => $myReservation ? [
                'id' => $myReservation->id,
                'status' => $myReservation->status->value,
                'queue_position' => $queuePosition,
                'created_at' => $myReservation->created_at?->toDateString() ?? '',
            ] : null,
            'waitlistCount' => $waitlistCount,
            'reviews' => $reviews->values()->all(),
            'myReview' => $ownReview ? [
                'id' => $ownReview->id,
                'rating' => $ownReview->rating,
                'comment' => $ownReview->comment ?? '',
            ] : null,
            'ratingSummary' => [
                'average' => $reviews->isNotEmpty() ? round((float) $reviews->avg('rating'), 1) : null,
                'count' => $reviews->count(),
            ],
            'borrowEligibility' => $this->buildBorrowEligibility($member),
            'dailyFineRate' => Borrowing::DAILY_FINE_RATE,
        ]);
    }

    /**
     * Submit a borrow request for the authenticated client pending administrator confirmation.
     */
    public function borrow(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'book_id' => ['required', 'integer', 'exists:books,id'],
            'borrowed_at' => ['nullable', 'date', 'after_or_equal:today'],
            'due_at' => ['nullable', 'date', 'after_or_equal:borrowed_at'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $settings = LibrarySetting::current();
        $defaultLoanDays = (int) $settings['default_loan_days'];
        $maxActiveLoans = (int) $settings['max_active_borrowings'];

        $borrowedAt = $validated['borrowed_at'] ?? now()->toDateString();
        $dueAt = $validated['due_at'] ?? now()->parse($borrowedAt)->addDays($defaultLoanDays)->toDateString();

        $user = $request->user();
        /** @var Member|null $member */
        $member = $user?->member;

        if (! $member) {
            return back()->with('error', 'No library member profile is linked to this account.');
        }

        if (! $member->isActive()) {
            return back()->with('error', 'Your membership is currently suspended. Please contact an administrator.');
        }

        $unpaidFinesTotal = $member->unpaidFinesTotal();
        if ($unpaidFinesTotal > 0) {
            return back()->with(
                'error',
                sprintf(
                    'You have an unpaid fine balance of %s. Please settle unpaid fines before borrowing another book.',
                    LibrarySetting::formatMoney($unpaidFinesTotal),
                ),
            );
        }

        $errorMessage = null;
        /** @var Borrowing|null $createdBorrowing */
        $createdBorrowing = null;
        /** @var Book|null $borrowedBook */
        $borrowedBook = null;
        $clientMessage = trim((string) ($validated['notes'] ?? ''));

        DB::transaction(function () use ($member, $validated, $borrowedAt, $dueAt, $clientMessage, $maxActiveLoans, &$errorMessage, &$createdBorrowing, &$borrowedBook): void {
            $book = Book::lockForUpdate()->findOrFail($validated['book_id']);

            $activeOrPendingCount = Borrowing::query()
                ->where('member_id', $member->id)
                ->whereIn('status', [
                    BorrowingStatus::Pending,
                    BorrowingStatus::Borrowed,
                    BorrowingStatus::ReturnRequested,
                ])
                ->count();

            if ($activeOrPendingCount >= $maxActiveLoans) {
                $errorMessage = sprintf(
                    'Borrow limit reached. You can hold at most %d active or pending book loans at a time.',
                    $maxActiveLoans,
                );

                return;
            }

            $alreadyRequestedOrBorrowed = Borrowing::query()
                ->where('member_id', $member->id)
                ->where('book_id', $book->id)
                ->whereIn('status', [
                    BorrowingStatus::Pending,
                    BorrowingStatus::Borrowed,
                    BorrowingStatus::ReturnRequested,
                ])
                ->exists();

            if ($alreadyRequestedOrBorrowed) {
                $errorMessage = 'You already have a pending request or active loan for this book.';

                return;
            }

            if (! $book->isAvailable()) {
                $errorMessage = 'No copies of this book are currently available. You can reserve it to join the waitlist.';

                return;
            }

            $createdBorrowing = Borrowing::create([
                'book_id' => $book->id,
                'book_title' => $book->title,
                'member_id' => $member->id,
                'member_name' => $member->name,
                'borrowed_at' => $borrowedAt,
                'due_at' => $dueAt,
                'status' => BorrowingStatus::Pending,
                'fine_amount' => 0,
                'notes' => $clientMessage !== '' ? $clientMessage : null,
            ]);

            BookReservation::query()
                ->where('book_id', $book->id)
                ->where('member_id', $member->id)
                ->whereIn('status', [ReservationStatus::Waiting, ReservationStatus::Notified])
                ->update([
                    'status' => ReservationStatus::Fulfilled,
                    'fulfilled_at' => now(),
                ]);

            $borrowedBook = $book;
        });

        if ($errorMessage !== null) {
            return back()->with('error', $errorMessage);
        }

        if ($createdBorrowing && $borrowedBook && $user) {
            $user->notify(new LibraryActivityNotification(
                type: 'borrow_requested',
                title: 'Borrow Request Submitted',
                message: sprintf(
                    'Your borrow request for "%s" is awaiting administrator confirmation.',
                    $borrowedBook->title,
                ),
                actionUrl: '/client/borrowings?status=pending',
                borrowingId: $createdBorrowing->id,
            ));

            $adminMessage = $clientMessage !== ''
                ? sprintf(
                    '%s (%s) requested to borrow "%s". Message: "%s"',
                    $member->name,
                    $member->member_code,
                    $borrowedBook->title,
                    $clientMessage,
                )
                : sprintf(
                    '%s (%s) requested to borrow "%s".',
                    $member->name,
                    $member->member_code,
                    $borrowedBook->title,
                );

            $admins = User::where('role', UserRole::Admin)->get();
            Notification::send($admins, new LibraryActivityNotification(
                type: 'borrow_requested',
                title: 'Borrow Request Pending',
                message: $adminMessage,
                actionUrl: '/borrowings?status=pending',
                borrowingId: $createdBorrowing->id,
            ));
        }

        return back()->with('success', 'Borrow request submitted. Waiting for administrator confirmation.');
    }

    /**
     * Display borrowing records belonging to the authenticated client.
     */
    public function borrowings(Request $request, DueDateReminderService $reminderService): Response
    {
        $member = $request->user()?->member;
        $reminderService->sendForMember($member);

        $status = (string) $request->string('status', 'all');
        $today = now()->toDateString();

        $borrowings = Borrowing::query()
            ->with('book:id,title,author,isbn,shelf_location')
            ->where('member_id', $member?->id ?? 0)
            ->when($status === 'pending', fn ($query) => $query->where('status', BorrowingStatus::Pending))
            ->when($status === 'borrowed', fn ($query) => $query->where('status', BorrowingStatus::Borrowed))
            ->when($status === 'return_requested', fn ($query) => $query->where('status', BorrowingStatus::ReturnRequested))
            ->when($status === 'returned', fn ($query) => $query->where('status', BorrowingStatus::Returned))
            ->when($status === 'rejected', fn ($query) => $query->where('status', BorrowingStatus::Rejected))
            ->when($status === 'cancelled', fn ($query) => $query->where('status', BorrowingStatus::Cancelled))
            ->when($status === 'renewal_requested', fn ($query) => $query->where('renewal_status', 'requested'))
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
                'book_author' => $borrowing->book?->author ?? '',
                'book_isbn' => $borrowing->book?->isbn ?? '',
                'shelf_location' => $borrowing->book?->shelf_location,
                'borrowed_at' => $borrowing->borrowed_at->toDateString(),
                'due_at' => $borrowing->due_at->toDateString(),
                'return_requested_at' => $borrowing->return_requested_at?->toDateString(),
                'returned_at' => $borrowing->returned_at?->toDateString(),
                'status' => $borrowing->status->value,
                'is_overdue' => $borrowing->isOverdue(),
                'notes' => $borrowing->notes,
                'renewal_status' => $borrowing->renewal_status ?? 'none',
                'renewal_requested_due_at' => $borrowing->renewal_requested_due_at?->toDateString(),
                'renewal_reason' => $borrowing->renewal_reason,
                'renewal_count' => $borrowing->renewal_count ?? 0,
                'max_renewals' => (int) LibrarySetting::current()['max_renewals'],
                'can_renew' => $borrowing->canRequestRenewal(),
                'fine_paid' => $borrowing->isFinePaid(),
                'fine_receipt_number' => $borrowing->fine_receipt_number,
                'estimated_fine' => in_array($borrowing->status, [BorrowingStatus::Borrowed, BorrowingStatus::ReturnRequested], true)
                    ? $borrowing->calculateFine()
                    : (float) $borrowing->fine_amount,
            ]);

        $pendingBorrowCount = $member
            ? $member->borrowings()->where('status', BorrowingStatus::Pending)->count()
            : 0;

        $activeCount = $member
            ? $member->borrowings()->where('status', BorrowingStatus::Borrowed)->count()
            : 0;

        $pendingReturnCount = $member
            ? $member->borrowings()->where('status', BorrowingStatus::ReturnRequested)->count()
            : 0;

        $pendingRenewalCount = $member
            ? $member->borrowings()->where('renewal_status', 'requested')->count()
            : 0;

        $overdueCount = $member
            ? $member->borrowings()
                ->whereIn('status', [BorrowingStatus::Borrowed, BorrowingStatus::ReturnRequested])
                ->whereDate('due_at', '<', $today)
                ->count()
            : 0;

        return Inertia::render('Client/Borrowings', [
            'borrowings' => $borrowings,
            'summary' => [
                'pendingBorrowCount' => $pendingBorrowCount,
                'activeCount' => $activeCount,
                'pendingReturnCount' => $pendingReturnCount,
                'pendingRenewalCount' => $pendingRenewalCount,
                'overdueCount' => $overdueCount,
                'dailyFineRate' => (float) LibrarySetting::current()['daily_fine_rate'],
                'defaultRenewalDays' => (int) LibrarySetting::current()['default_renewal_days'],
            ],
            'filters' => [
                'status' => $status,
            ],
        ]);
    }

    /**
     * Submit a loan extension / renewal request before the due date.
     */
    public function requestRenewal(Request $request, Borrowing $borrowing): RedirectResponse
    {
        $user = $request->user();
        /** @var Member|null $member */
        $member = $user?->member;

        if (! $member || $borrowing->member_id !== $member->id) {
            abort(403, 'You are not authorized to renew this borrowing.');
        }

        $validated = $request->validate([
            'due_at' => ['required', 'date'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $requestedDue = Carbon::parse($validated['due_at'])->startOfDay();
        $currentDue = $borrowing->due_at->startOfDay();

        if ($requestedDue->lte($currentDue)) {
            return back()->withErrors([
                'due_at' => 'Requested due date must be after your current due date ('.$currentDue->toDateString().').',
            ]);
        }

        if ($requestedDue->gt($currentDue->copy()->addDays(30))) {
            return back()->withErrors([
                'due_at' => 'Extensions can be requested for at most 30 days beyond the current due date.',
            ]);
        }

        $errorMessage = null;
        /** @var Borrowing|null $updatedBorrowing */
        $updatedBorrowing = null;

        DB::transaction(function () use ($borrowing, $requestedDue, $validated, &$errorMessage, &$updatedBorrowing): void {
            $locked = Borrowing::with('book:id,title')->lockForUpdate()->findOrFail($borrowing->id);

            if ($locked->status !== BorrowingStatus::Borrowed) {
                $errorMessage = 'Only active loans can request a due date extension.';

                return;
            }

            if ($locked->isOverdue()) {
                $errorMessage = 'Overdue loans cannot be renewed. Please return the book and settle any overdue fines.';

                return;
            }

            if (($locked->renewal_status ?? 'none') === 'requested') {
                $errorMessage = 'A renewal request is already pending administrator approval.';

                return;
            }

            if (($locked->renewal_count ?? 0) >= (int) LibrarySetting::current()['max_renewals']) {
                $errorMessage = sprintf('Maximum of %d loan renewals already reached for this borrowing.', (int) LibrarySetting::current()['max_renewals']);

                return;
            }

            $reason = trim((string) ($validated['reason'] ?? ''));

            $locked->update([
                'renewal_status' => 'requested',
                'renewal_requested_due_at' => $requestedDue->toDateString(),
                'renewal_reason' => $reason !== '' ? $reason : null,
            ]);

            $updatedBorrowing = $locked;
        });

        if ($errorMessage !== null) {
            return back()->with('error', $errorMessage);
        }

        if ($updatedBorrowing && $user) {
            $bookTitle = $updatedBorrowing->book?->title ?? $updatedBorrowing->book_title ?? 'your book';

            $user->notify(new LibraryActivityNotification(
                type: 'renewal_requested',
                title: 'Renewal Request Submitted',
                message: sprintf(
                    'Your extension request for "%s" to %s is awaiting administrator approval.',
                    $bookTitle,
                    $requestedDue->toDateString(),
                ),
                actionUrl: '/client/borrowings?status=renewal_requested',
                borrowingId: $updatedBorrowing->id,
            ));

            $admins = User::where('role', UserRole::Admin)->get();
            Notification::send($admins, new LibraryActivityNotification(
                type: 'renewal_requested',
                title: 'Loan Renewal Pending',
                message: sprintf(
                    '%s (%s) requested to extend "%s" until %s.',
                    $member->name,
                    $member->member_code,
                    $bookTitle,
                    $requestedDue->toDateString(),
                ),
                actionUrl: '/borrowings?status=renewal_requested',
                borrowingId: $updatedBorrowing->id,
            ));
        }

        return back()->with('success', 'Renewal request submitted. Waiting for administrator approval.');
    }

    /**
     * Display overdue accruing, unpaid, and paid library fines for the authenticated client.
     */
    public function fines(Request $request, DueDateReminderService $reminderService): Response
    {
        $member = $request->user()?->member;
        $reminderService->sendForMember($member);

        $status = (string) $request->string('status', 'all');
        $today = now()->toDateString();

        $baseFineQuery = Borrowing::query()
            ->with('book:id,title,author,isbn,shelf_location')
            ->where('member_id', $member?->id ?? 0)
            ->where(function ($query) use ($today): void {
                $query->where(function ($activeOverdue) use ($today): void {
                    $activeOverdue->whereIn('status', [BorrowingStatus::Borrowed, BorrowingStatus::ReturnRequested])
                        ->whereDate('due_at', '<', $today);
                })->orWhere(function ($recordedFine): void {
                    $recordedFine->where('status', BorrowingStatus::Returned)
                        ->where('fine_amount', '>', 0);
                });
            });

        $accruingRecords = $member
            ? $member->borrowings()
                ->whereIn('status', [BorrowingStatus::Borrowed, BorrowingStatus::ReturnRequested])
                ->whereDate('due_at', '<', $today)
                ->get()
            : collect();

        $accruingTotal = round(
            (float) $accruingRecords->sum(fn (Borrowing $borrowing): float => $borrowing->calculateFine()),
            2,
        );

        $recordedCollection = $member
            ? $member->borrowings()
                ->where('status', BorrowingStatus::Returned)
                ->where('fine_amount', '>', 0)
                ->get()
            : collect();

        $recordedCount = $recordedCollection->count();
        $recordedTotal = round((float) $recordedCollection->sum('fine_amount'), 2);
        $paidTotal = round((float) $recordedCollection->whereNotNull('fine_paid_at')->sum('fine_amount'), 2);
        $unpaidRecordedTotal = round((float) $recordedCollection->whereNull('fine_paid_at')->sum('fine_amount'), 2);

        $fines = (clone $baseFineQuery)
            ->when($status === 'accruing', function ($query) use ($today): void {
                $query->whereIn('status', [BorrowingStatus::Borrowed, BorrowingStatus::ReturnRequested])
                    ->whereDate('due_at', '<', $today);
            })
            ->when($status === 'recorded', function ($query): void {
                $query->where('status', BorrowingStatus::Returned)
                    ->where('fine_amount', '>', 0);
            })
            ->when($status === 'unpaid', function ($query): void {
                $query->whereNull('fine_paid_at');
            })
            ->when($status === 'paid', function ($query): void {
                $query->whereNotNull('fine_paid_at');
            })
            ->latest('due_at')
            ->paginate(10)
            ->withQueryString()
            ->through(function (Borrowing $borrowing): array {
                $isActive = in_array($borrowing->status, [BorrowingStatus::Borrowed, BorrowingStatus::ReturnRequested], true);
                $fineAmount = $isActive
                    ? $borrowing->calculateFine()
                    : (float) $borrowing->fine_amount;

                $overdueDays = $isActive
                    ? $borrowing->overdueDays()
                    : (Borrowing::DAILY_FINE_RATE > 0
                        ? (int) round($fineAmount / Borrowing::DAILY_FINE_RATE)
                        : 0);

                return [
                    'id' => $borrowing->id,
                    'book_id' => $borrowing->book_id,
                    'book_title' => $borrowing->book?->title ?? $borrowing->book_title ?? 'Unknown Book',
                    'book_author' => $borrowing->book?->author ?? '',
                    'book_isbn' => $borrowing->book?->isbn ?? '',
                    'shelf_location' => $borrowing->book?->shelf_location,
                    'borrowed_at' => $borrowing->borrowed_at->toDateString(),
                    'due_at' => $borrowing->due_at->toDateString(),
                    'return_requested_at' => $borrowing->return_requested_at?->toDateString(),
                    'returned_at' => $borrowing->returned_at?->toDateString(),
                    'status' => $borrowing->status->value,
                    'overdue_days' => $overdueDays,
                    'fine_amount' => $fineAmount,
                    'is_accruing' => $isActive,
                    'fine_paid' => $borrowing->isFinePaid(),
                    'fine_paid_at' => $borrowing->fine_paid_at?->format('Y-m-d h:i A'),
                    'fine_payment_method' => $borrowing->fine_payment_method,
                    'fine_receipt_number' => $borrowing->fine_receipt_number,
                ];
            });

        return Inertia::render('Client/Fines', [
            'fines' => $fines,
            'summary' => [
                'accruingCount' => $accruingRecords->count(),
                'accruingTotal' => $accruingTotal,
                'recordedCount' => $recordedCount,
                'recordedTotal' => $recordedTotal,
                'unpaidTotal' => round($accruingTotal + $unpaidRecordedTotal, 2),
                'paidTotal' => $paidTotal,
                'totalFines' => round($accruingTotal + $recordedTotal, 2),
                'dailyFineRate' => Borrowing::DAILY_FINE_RATE,
            ],
            'filters' => [
                'status' => $status,
            ],
        ]);
    }

    /**
     * Display the client's saved wishlist books.
     */
    public function wishlist(Request $request): Response
    {
        $member = $request->user()?->member;

        $items = BookWishlist::query()
            ->with(['book.category:id,name'])
            ->where('member_id', $member?->id ?? 0)
            ->latest('id')
            ->get()
            ->filter(fn (BookWishlist $entry): bool => $entry->book !== null)
            ->map(function (BookWishlist $entry) use ($member): array {
                /** @var Book $book */
                $book = $entry->book;
                $reviewsAvg = $book->reviews()->avg('rating');
                $reviewsCount = $book->reviews()->count();

                $existingLoanStatus = $member
                    ? $member->borrowings()
                        ->where('book_id', $book->id)
                        ->whereIn('status', [
                            BorrowingStatus::Pending,
                            BorrowingStatus::Borrowed,
                            BorrowingStatus::ReturnRequested,
                        ])
                        ->value('status')
                    : null;

                $isReserved = $member
                    ? $member->reservations()
                        ->where('book_id', $book->id)
                        ->whereIn('status', [ReservationStatus::Waiting, ReservationStatus::Notified])
                        ->exists()
                    : false;

                return [
                    'id' => $entry->id,
                    'book_id' => $book->id,
                    'title' => $book->title,
                    'author' => $book->author,
                    'isbn' => $book->isbn,
                    'category_name' => $book->category?->name,
                    'shelf_location' => $book->shelf_location,
                    'available_copies' => $book->available_copies,
                    'total_copies' => $book->total_copies,
                    'cover_image_url' => $book->coverImageUrl(),
                    'average_rating' => $reviewsAvg !== null ? round((float) $reviewsAvg, 1) : null,
                    'reviews_count' => $reviewsCount,
                    'existing_loan_status' => $existingLoanStatus instanceof BorrowingStatus ? $existingLoanStatus->value : $existingLoanStatus,
                    'is_reserved' => $isReserved,
                    'saved_at' => $entry->created_at?->toDateString() ?? '',
                ];
            })
            ->values();

        return Inertia::render('Client/Wishlist', [
            'items' => $items,
            'borrowEligibility' => $this->buildBorrowEligibility($member),
        ]);
    }

    /**
     * Add or remove a book from the client's wishlist.
     */
    public function toggleWishlist(Request $request, Book $book): RedirectResponse
    {
        $user = $request->user();
        /** @var Member|null $member */
        $member = $user?->member;

        if (! $member) {
            return back()->with('error', 'No library member profile is linked to this account.');
        }

        $existing = BookWishlist::query()
            ->where('book_id', $book->id)
            ->where('member_id', $member->id)
            ->first();

        if ($existing) {
            $existing->delete();

            return back()->with('success', sprintf('Removed "%s" from your wishlist.', $book->title));
        }

        BookWishlist::create([
            'book_id' => $book->id,
            'member_id' => $member->id,
            'user_id' => $user?->id,
        ]);

        return back()->with('success', sprintf('Saved "%s" to your wishlist.', $book->title));
    }

    /**
     * Display waitlist reservations belonging to the authenticated client.
     */
    public function reservations(Request $request): Response
    {
        $member = $request->user()?->member;

        $reservations = BookReservation::query()
            ->with('book.category:id,name')
            ->where('member_id', $member?->id ?? 0)
            ->latest('id')
            ->get()
            ->map(function (BookReservation $reservation): array {
                $queuePosition = null;
                if ($reservation->status === ReservationStatus::Waiting) {
                    $queuePosition = BookReservation::query()
                        ->where('book_id', $reservation->book_id)
                        ->where('status', ReservationStatus::Waiting)
                        ->where('id', '<=', $reservation->id)
                        ->count();
                }

                return [
                    'id' => $reservation->id,
                    'book_id' => $reservation->book_id,
                    'book_title' => $reservation->book?->title ?? 'Unknown Book',
                    'book_author' => $reservation->book?->author ?? '',
                    'book_isbn' => $reservation->book?->isbn ?? '',
                    'category_name' => $reservation->book?->category?->name,
                    'available_copies' => $reservation->book?->available_copies ?? 0,
                    'cover_image_url' => $reservation->book?->coverImageUrl(),
                    'status' => $reservation->status->value,
                    'queue_position' => $queuePosition,
                    'notified_at' => $reservation->notified_at?->toDateString(),
                    'fulfilled_at' => $reservation->fulfilled_at?->toDateString(),
                    'cancelled_at' => $reservation->cancelled_at?->toDateString(),
                    'created_at' => $reservation->created_at?->toDateString() ?? '',
                ];
            })
            ->values();

        return Inertia::render('Client/Reservations', [
            'reservations' => $reservations,
            'summary' => [
                'waitingCount' => $reservations->where('status', ReservationStatus::Waiting->value)->count(),
                'notifiedCount' => $reservations->where('status', ReservationStatus::Notified->value)->count(),
                'fulfilledCount' => $reservations->where('status', ReservationStatus::Fulfilled->value)->count(),
            ],
        ]);
    }

    /**
     * Place a waitlist reservation when a book has 0 available copies.
     */
    public function reserve(Request $request, Book $book): RedirectResponse
    {
        $user = $request->user();
        /** @var Member|null $member */
        $member = $user?->member;

        if (! $member) {
            return back()->with('error', 'No library member profile is linked to this account.');
        }

        if (! $member->isActive()) {
            return back()->with('error', 'Your membership is currently suspended. Please contact an administrator.');
        }

        if ($book->available_copies > 0) {
            return back()->with('error', 'Copies of this book are available now — you can submit a borrow request directly.');
        }

        $hasActiveLoan = Borrowing::query()
            ->where('member_id', $member->id)
            ->where('book_id', $book->id)
            ->whereIn('status', [
                BorrowingStatus::Pending,
                BorrowingStatus::Borrowed,
                BorrowingStatus::ReturnRequested,
            ])
            ->exists();

        if ($hasActiveLoan) {
            return back()->with('error', 'You already have a pending request or active loan for this book.');
        }

        $alreadyReserved = BookReservation::query()
            ->where('member_id', $member->id)
            ->where('book_id', $book->id)
            ->whereIn('status', [ReservationStatus::Waiting, ReservationStatus::Notified])
            ->exists();

        if ($alreadyReserved) {
            return back()->with('error', 'You already have an active reservation on the waitlist for this book.');
        }

        $reservation = BookReservation::create([
            'book_id' => $book->id,
            'member_id' => $member->id,
            'user_id' => $user?->id,
            'status' => ReservationStatus::Waiting,
        ]);

        $position = BookReservation::query()
            ->where('book_id', $book->id)
            ->where('status', ReservationStatus::Waiting)
            ->where('id', '<=', $reservation->id)
            ->count();

        if ($user) {
            $user->notify(new LibraryActivityNotification(
                type: 'reservation_placed',
                title: 'Added to Waitlist',
                message: sprintf(
                    'You are #%d on the waitlist for "%s". We will notify you as soon as a copy is returned.',
                    $position,
                    $book->title,
                ),
                actionUrl: '/client/reservations',
            ));
        }

        return back()->with('success', sprintf('Reserved "%s" (Waitlist #%d). We will notify you when a copy is returned.', $book->title, $position));
    }

    /**
     * Cancel a pending or notified waitlist reservation.
     */
    public function cancelReservation(Request $request, BookReservation $reservation): RedirectResponse
    {
        $member = $request->user()?->member;

        if (! $member || $reservation->member_id !== $member->id) {
            abort(403, 'You are not authorized to cancel this reservation.');
        }

        if (! in_array($reservation->status, [ReservationStatus::Waiting, ReservationStatus::Notified], true)) {
            return back()->with('error', 'This reservation can no longer be cancelled.');
        }

        $reservation->update([
            'status' => ReservationStatus::Cancelled,
            'cancelled_at' => now(),
        ]);

        return back()->with('success', 'Reservation cancelled.');
    }

    /**
     * Create or update the authenticated client's rating and review for a book.
     */
    public function storeReview(Request $request, Book $book): RedirectResponse
    {
        $user = $request->user();
        /** @var Member|null $member */
        $member = $user?->member;

        if (! $member) {
            return back()->with('error', 'No library member profile is linked to this account.');
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $comment = trim((string) ($validated['comment'] ?? ''));

        BookReview::updateOrCreate(
            [
                'book_id' => $book->id,
                'member_id' => $member->id,
            ],
            [
                'user_id' => $user?->id,
                'rating' => (int) $validated['rating'],
                'comment' => $comment !== '' ? $comment : null,
            ],
        );

        return back()->with('success', 'Your rating and review have been saved.');
    }

    /**
     * Delete a book review authored by the authenticated client (or an administrator).
     */
    public function destroyReview(Request $request, BookReview $review): RedirectResponse
    {
        $user = $request->user();
        $member = $user?->member;

        if (! $user?->isAdmin() && (! $member || $review->member_id !== $member->id)) {
            abort(403, 'You are not authorized to remove this review.');
        }

        $review->delete();

        return back()->with('success', 'Review removed.');
    }

    /**
     * Display frequently asked questions for library clients.
     */
    public function faqs(): Response
    {
        $settings = LibrarySetting::current();

        return Inertia::render('Client/Faqs', [
            'dailyFineRate' => (float) $settings['daily_fine_rate'],
            'maxActiveBorrowings' => (int) $settings['max_active_borrowings'],
        ]);
    }

    /**
     * Cancel a pending client borrow request before administrator approval.
     */
    public function cancelBorrow(Request $request, Borrowing $borrowing): RedirectResponse
    {
        $user = $request->user();
        /** @var Member|null $member */
        $member = $user?->member;

        if (! $member || $borrowing->member_id !== $member->id) {
            abort(403, 'You are not authorized to cancel this borrow request.');
        }

        if ($borrowing->status !== BorrowingStatus::Pending) {
            return back()->with('error', 'Only pending borrow requests awaiting approval can be cancelled.');
        }

        $borrowing->update([
            'status' => BorrowingStatus::Cancelled,
        ]);

        return back()->with('success', 'Pending borrow request cancelled.');
    }

    /**
     * Submit a client return request so an administrator can confirm receipt.
     */
    public function requestReturn(Request $request, Borrowing $borrowing): RedirectResponse
    {
        $user = $request->user();
        /** @var Member|null $member */
        $member = $user?->member;

        if (! $member || $borrowing->member_id !== $member->id) {
            abort(403, 'You are not authorized to return this borrowing.');
        }

        $errorMessage = null;
        /** @var Borrowing|null $updatedBorrowing */
        $updatedBorrowing = null;

        DB::transaction(function () use ($borrowing, $user, $member, &$errorMessage, &$updatedBorrowing): void {
            $locked = Borrowing::with('book:id,title')->lockForUpdate()->findOrFail($borrowing->id);

            if ($locked->status === BorrowingStatus::Returned) {
                $errorMessage = 'This book has already been returned and confirmed.';

                return;
            }

            if ($locked->status === BorrowingStatus::ReturnRequested) {
                $errorMessage = 'Return has already been submitted and is waiting for administrator confirmation.';

                return;
            }

            if ($locked->status !== BorrowingStatus::Borrowed) {
                $errorMessage = 'Only confirmed active loans can be returned.';

                return;
            }

            $returnRequestedDate = now()->startOfDay();

            $locked->update([
                'status' => BorrowingStatus::ReturnRequested,
                'return_requested_at' => $returnRequestedDate->toDateString(),
            ]);

            BorrowReturn::updateOrCreate(
                ['borrowing_id' => $locked->id],
                [
                    'book_id' => $locked->book_id,
                    'book_title' => $locked->book?->title ?? $locked->book_title,
                    'member_id' => $locked->member_id,
                    'member_name' => $member->name,
                    'requested_by_user_id' => $user?->id,
                    'confirmed_by_user_id' => null,
                    'borrowed_at' => $locked->borrowed_at->toDateString(),
                    'due_at' => $locked->due_at->toDateString(),
                    'return_requested_at' => $returnRequestedDate->toDateString(),
                    'returned_at' => null,
                    'status' => BorrowingStatus::ReturnRequested,
                    'overdue_days' => $locked->overdueDays($returnRequestedDate),
                    'fine_amount' => $locked->calculateFine($returnRequestedDate),
                    'notes' => $locked->notes,
                ],
            );

            $updatedBorrowing = $locked;
        });

        if ($errorMessage !== null) {
            return back()->with('error', $errorMessage);
        }

        if ($updatedBorrowing && $user) {
            $bookTitle = $updatedBorrowing->book?->title ?? 'your book';

            $user->notify(new LibraryActivityNotification(
                type: 'return_requested',
                title: 'Return Submitted',
                message: sprintf(
                    'Your return request for "%s" has been submitted. Awaiting administrator confirmation.',
                    $bookTitle,
                ),
                actionUrl: '/client/borrowings?status=return_requested',
                borrowingId: $updatedBorrowing->id,
            ));

            $admins = User::where('role', UserRole::Admin)->get();
            Notification::send($admins, new LibraryActivityNotification(
                type: 'return_requested',
                title: 'Return Pending Confirmation',
                message: sprintf(
                    '%s (%s) returned "%s". Please confirm receipt.',
                    $member->name,
                    $member->member_code,
                    $bookTitle,
                ),
                actionUrl: '/borrowings?status=return_requested',
                borrowingId: $updatedBorrowing->id,
            ));
        }

        return back()->with('success', 'Return submitted. Waiting for administrator confirmation.');
    }

    /**
     * Build borrow eligibility metadata (borrow limit + unpaid fine status) for the client UI.
     *
     * @return array{activeLoansCount: int, maxActiveLoans: int, unpaidFinesTotal: float, canBorrow: bool, blockReason: ?string}
     */
    private function buildBorrowEligibility(?Member $member): array
    {
        $maxActiveLoans = (int) LibrarySetting::current()['max_active_borrowings'];

        if (! $member) {
            return [
                'activeLoansCount' => 0,
                'maxActiveLoans' => $maxActiveLoans,
                'unpaidFinesTotal' => 0.0,
                'canBorrow' => false,
                'blockReason' => 'No library member profile linked.',
            ];
        }

        $activeLoansCount = $member->activeLoansCount();
        $unpaidFinesTotal = $member->unpaidFinesTotal();

        $blockReason = null;
        if (! $member->isActive()) {
            $blockReason = 'Membership is currently suspended.';
        } elseif ($unpaidFinesTotal > 0) {
            $blockReason = sprintf(
                'Unpaid fine balance of %s must be settled before borrowing.',
                LibrarySetting::formatMoney($unpaidFinesTotal),
            );
        } elseif ($activeLoansCount >= $maxActiveLoans) {
            $blockReason = sprintf(
                'Borrow limit reached (%d / %d active or pending books).',
                $activeLoansCount,
                $maxActiveLoans,
            );
        }

        return [
            'activeLoansCount' => $activeLoansCount,
            'maxActiveLoans' => $maxActiveLoans,
            'unpaidFinesTotal' => $unpaidFinesTotal,
            'canBorrow' => $blockReason === null,
            'blockReason' => $blockReason,
        ];
    }
}
