<?php

namespace App\Http\Controllers;

use App\Enums\BorrowingStatus;
use App\Enums\UserRole;
use App\Models\Book;
use App\Models\Borrowing;
use App\Models\BorrowReturn;
use App\Models\Category;
use App\Models\Member;
use App\Models\User;
use App\Notifications\LibraryActivityNotification;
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
    public function catalog(Request $request): Response
    {
        $search = trim((string) $request->string('search'));
        $categoryId = $request->integer('category_id') ?: null;
        $availability = (string) $request->string('availability', 'all');

        $books = Book::query()
            ->with('category:id,name')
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
            ]);

        $categories = Category::query()
            ->orderBy('name')
            ->get(['id', 'name']);

        $member = $request->user()?->member;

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

        return Inertia::render('Client/Catalog', [
            'books' => $books,
            'categories' => $categories,
            'pendingBookIds' => $pendingBookIds,
            'activeBookIds' => $activeBookIds,
            'dailyFineRate' => Borrowing::DAILY_FINE_RATE,
            'filters' => [
                'search' => $search,
                'category_id' => $categoryId ? (string) $categoryId : '',
                'availability' => $availability,
            ],
        ]);
    }

    /**
     * Display full details for a single book in the client catalog.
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

        $borrowedAt = $validated['borrowed_at'] ?? now()->toDateString();
        $dueAt = $validated['due_at'] ?? now()->parse($borrowedAt)->addDays(14)->toDateString();

        $user = $request->user();
        /** @var Member|null $member */
        $member = $user?->member;

        if (! $member) {
            return back()->with('error', 'No library member profile is linked to this account.');
        }

        if (! $member->isActive()) {
            return back()->with('error', 'Your membership is currently suspended. Please contact an administrator.');
        }

        $errorMessage = null;
        /** @var Borrowing|null $createdBorrowing */
        $createdBorrowing = null;
        /** @var Book|null $borrowedBook */
        $borrowedBook = null;
        $clientMessage = trim((string) ($validated['notes'] ?? ''));

        DB::transaction(function () use ($member, $validated, $borrowedAt, $dueAt, $clientMessage, &$errorMessage, &$createdBorrowing, &$borrowedBook): void {
            $book = Book::lockForUpdate()->findOrFail($validated['book_id']);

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
                $errorMessage = 'No copies of this book are currently available.';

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
    public function borrowings(Request $request): Response
    {
        $status = (string) $request->string('status', 'all');
        $today = now()->toDateString();
        $member = $request->user()?->member;

        $borrowings = Borrowing::query()
            ->with('book:id,title,author,isbn,shelf_location')
            ->where('member_id', $member?->id ?? 0)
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
                'book_title' => $borrowing->book?->title ?? 'Unknown Book',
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
                'overdueCount' => $overdueCount,
                'dailyFineRate' => Borrowing::DAILY_FINE_RATE,
            ],
            'filters' => [
                'status' => $status,
            ],
        ]);
    }

    /**
     * Display overdue accruing and recorded library fines for the authenticated client.
     */
    public function fines(Request $request): Response
    {
        $status = (string) $request->string('status', 'all');
        $today = now()->toDateString();
        $member = $request->user()?->member;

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

        $recordedQuery = $member
            ? $member->borrowings()
                ->where('status', BorrowingStatus::Returned)
                ->where('fine_amount', '>', 0)
            : null;

        $recordedCount = $recordedQuery ? $recordedQuery->count() : 0;
        $recordedTotal = $recordedQuery ? round((float) $recordedQuery->sum('fine_amount'), 2) : 0.00;

        $fines = (clone $baseFineQuery)
            ->when($status === 'accruing', function ($query) use ($today): void {
                $query->whereIn('status', [BorrowingStatus::Borrowed, BorrowingStatus::ReturnRequested])
                    ->whereDate('due_at', '<', $today);
            })
            ->when($status === 'recorded', function ($query): void {
                $query->where('status', BorrowingStatus::Returned)
                    ->where('fine_amount', '>', 0);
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
                    ? ($borrowing->isOverdue()
                        ? (int) $borrowing->due_at->startOfDay()->diffInDays(($borrowing->return_requested_at ?? now())->startOfDay())
                        : 0)
                    : (Borrowing::DAILY_FINE_RATE > 0
                        ? (int) round($fineAmount / Borrowing::DAILY_FINE_RATE)
                        : 0);

                return [
                    'id' => $borrowing->id,
                    'book_id' => $borrowing->book_id,
                    'book_title' => $borrowing->book?->title ?? 'Unknown Book',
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
                ];
            });

        return Inertia::render('Client/Fines', [
            'fines' => $fines,
            'summary' => [
                'accruingCount' => $accruingRecords->count(),
                'accruingTotal' => $accruingTotal,
                'recordedCount' => $recordedCount,
                'recordedTotal' => $recordedTotal,
                'totalFines' => round($accruingTotal + $recordedTotal, 2),
                'dailyFineRate' => Borrowing::DAILY_FINE_RATE,
            ],
            'filters' => [
                'status' => $status,
            ],
        ]);
    }

    /**
     * Display frequently asked questions for library clients.
     */
    public function faqs(): Response
    {
        return Inertia::render('Client/Faqs', [
            'dailyFineRate' => Borrowing::DAILY_FINE_RATE,
        ]);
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
}
