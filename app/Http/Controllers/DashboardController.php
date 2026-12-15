<?php

namespace App\Http\Controllers;

use App\Enums\BorrowingStatus;
use App\Enums\MemberStatus;
use App\Models\Book;
use App\Models\Borrowing;
use App\Models\Category;
use App\Models\Member;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Display the library management dashboard.
     */
    public function __invoke(): Response
    {
        $today = now()->toDateString();

        $totalTitles = Book::count();
        $totalCopies = (int) Book::sum('total_copies');
        $availableCopies = (int) Book::sum('available_copies');
        $activeMembers = Member::where('status', MemberStatus::Active)->count();
        $totalMembers = Member::count();
        $activeBorrowingsCount = Borrowing::whereIn('status', [BorrowingStatus::Borrowed, BorrowingStatus::ReturnRequested])->count();
        $pendingBorrowsCount = Borrowing::where('status', BorrowingStatus::Pending)->count();
        $pendingReturnsCount = Borrowing::where('status', BorrowingStatus::ReturnRequested)->count();
        $overdueCount = Borrowing::whereIn('status', [BorrowingStatus::Borrowed, BorrowingStatus::ReturnRequested])
            ->whereDate('due_at', '<', $today)
            ->count();
        $totalFines = (float) Borrowing::sum('fine_amount');

        $recentBorrowings = Borrowing::query()
            ->with(['book:id,title,isbn', 'member:id,name,member_code'])
            ->latest('id')
            ->limit(8)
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
                'fine_amount' => (float) $borrowing->fine_amount,
                'estimated_fine' => in_array($borrowing->status, [BorrowingStatus::Borrowed, BorrowingStatus::ReturnRequested], true)
                    ? $borrowing->calculateFine()
                    : (float) $borrowing->fine_amount,
            ]);

        $overdueBorrowings = Borrowing::query()
            ->with(['book:id,title', 'member:id,name,member_code,phone'])
            ->whereIn('status', [BorrowingStatus::Borrowed, BorrowingStatus::ReturnRequested])
            ->whereDate('due_at', '<', $today)
            ->orderBy('due_at')
            ->limit(5)
            ->get()
            ->map(fn (Borrowing $borrowing): array => [
                'id' => $borrowing->id,
                'book_title' => $borrowing->book?->title ?? 'Unknown Book',
                'member_name' => $borrowing->member?->name ?? 'Unknown Member',
                'member_code' => $borrowing->member?->member_code ?? '',
                'due_at' => $borrowing->due_at->toDateString(),
                'estimated_fine' => $borrowing->calculateFine(),
            ]);

        $categoriesSummary = Category::query()
            ->withCount('books')
            ->orderBy('name')
            ->get()
            ->map(fn (Category $category): array => [
                'id' => $category->id,
                'name' => $category->name,
                'books_count' => $category->books_count,
            ]);

        return Inertia::render('Dashboard', [
            'stats' => [
                'totalTitles' => $totalTitles,
                'totalCopies' => $totalCopies,
                'availableCopies' => $availableCopies,
                'activeMembers' => $activeMembers,
                'totalMembers' => $totalMembers,
                'activeBorrowings' => $activeBorrowingsCount,
                'pendingBorrowsCount' => $pendingBorrowsCount,
                'pendingReturnsCount' => $pendingReturnsCount,
                'overdueCount' => $overdueCount,
                'totalFines' => $totalFines,
            ],
            'recentBorrowings' => $recentBorrowings,
            'overdueBorrowings' => $overdueBorrowings,
            'categoriesSummary' => $categoriesSummary,
            'dailyFineRate' => Borrowing::DAILY_FINE_RATE,
        ]);
    }
}
