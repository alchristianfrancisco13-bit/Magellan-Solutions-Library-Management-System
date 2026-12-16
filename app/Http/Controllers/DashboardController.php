<?php

namespace App\Http\Controllers;

use App\Enums\BorrowingStatus;
use App\Enums\MemberStatus;
use App\Enums\ReservationStatus;
use App\Models\Book;
use App\Models\BookReservation;
use App\Models\Borrowing;
use App\Models\Category;
use App\Models\LibrarySetting;
use App\Models\Member;
use App\Services\DueDateReminderService;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Display the library management dashboard.
     */
    public function __invoke(DueDateReminderService $reminderService): Response
    {
        $reminderService->sendAll();

        $settings = LibrarySetting::current();
        $today = now()->toDateString();

        $totalTitles = Book::count();
        $totalCopies = (int) Book::sum('total_copies');
        $availableCopies = (int) Book::sum('available_copies');
        $activeMembers = Member::where('status', MemberStatus::Active)->count();
        $totalMembers = Member::count();
        $activeBorrowingsCount = Borrowing::whereIn('status', [BorrowingStatus::Borrowed, BorrowingStatus::ReturnRequested])->count();
        $pendingBorrowsCount = Borrowing::where('status', BorrowingStatus::Pending)->count();
        $pendingReturnsCount = Borrowing::where('status', BorrowingStatus::ReturnRequested)->count();
        $pendingRenewalsCount = Borrowing::where('renewal_status', 'requested')->count();
        $waitingReservationsCount = BookReservation::whereIn('status', [ReservationStatus::Waiting, ReservationStatus::Notified])->count();
        $overdueCount = Borrowing::whereIn('status', [BorrowingStatus::Borrowed, BorrowingStatus::ReturnRequested])
            ->whereDate('due_at', '<', $today)
            ->count();
        $totalFines = (float) Borrowing::sum('fine_amount');
        $unpaidFinesTotal = (float) Borrowing::where('status', BorrowingStatus::Returned)
            ->where('fine_amount', '>', 0)
            ->whereNull('fine_paid_at')
            ->sum('fine_amount');

        $recentBorrowings = Borrowing::query()
            ->with(['book:id,title,isbn', 'member:id,name,member_code'])
            ->latest('id')
            ->limit(8)
            ->get()
            ->map(fn (Borrowing $borrowing): array => [
                'id' => $borrowing->id,
                'book_title' => $borrowing->book?->title ?? $borrowing->book_title ?? 'Unknown Book',
                'book_isbn' => $borrowing->book?->isbn ?? '',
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
                'book_title' => $borrowing->book?->title ?? $borrowing->book_title ?? 'Unknown Book',
                'member_name' => $borrowing->member?->name ?? $borrowing->member_name ?? 'Unknown Member',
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

        $monthlyTrend = [];
        for ($i = 5; $i >= 0; $i--) {
            $monthStart = now()->startOfMonth()->subMonths($i);
            $monthEnd = $monthStart->copy()->endOfMonth();

            $borrowedCount = Borrowing::query()
                ->whereBetween('borrowed_at', [$monthStart->toDateString(), $monthEnd->toDateString()])
                ->where('status', '!=', BorrowingStatus::Rejected)
                ->where('status', '!=', BorrowingStatus::Cancelled)
                ->count();

            $returnedCount = Borrowing::query()
                ->whereNotNull('returned_at')
                ->whereBetween('returned_at', [$monthStart->toDateString(), $monthEnd->toDateString()])
                ->count();

            $monthlyTrend[] = [
                'label' => $monthStart->format('M Y'),
                'shortLabel' => $monthStart->format('M'),
                'borrowed' => $borrowedCount,
                'returned' => $returnedCount,
            ];
        }

        $topBooks = Borrowing::query()
            ->select('book_id', DB::raw('count(*) as loans_count'))
            ->with('book:id,title,author')
            ->whereNotIn('status', [BorrowingStatus::Rejected->value, BorrowingStatus::Cancelled->value])
            ->groupBy('book_id')
            ->orderByDesc('loans_count')
            ->limit(5)
            ->get()
            ->map(fn (Borrowing $row): array => [
                'book_id' => $row->book_id,
                'title' => $row->book?->title ?? 'Unknown Book',
                'author' => $row->book?->author ?? '',
                'loans_count' => (int) $row->loans_count,
            ])
            ->values();

        $topBorrowers = Borrowing::query()
            ->select('member_id', DB::raw('count(*) as loans_count'))
            ->with('member:id,name,member_code')
            ->whereNotIn('status', [BorrowingStatus::Rejected->value, BorrowingStatus::Cancelled->value])
            ->groupBy('member_id')
            ->orderByDesc('loans_count')
            ->limit(5)
            ->get()
            ->map(fn (Borrowing $row): array => [
                'member_id' => $row->member_id,
                'name' => $row->member?->name ?? 'Unknown Member',
                'member_code' => $row->member?->member_code ?? '',
                'loans_count' => (int) $row->loans_count,
            ])
            ->values();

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
                'pendingRenewalsCount' => $pendingRenewalsCount,
                'waitingReservationsCount' => $waitingReservationsCount,
                'overdueCount' => $overdueCount,
                'totalFines' => $totalFines,
                'unpaidFinesTotal' => $unpaidFinesTotal,
            ],
            'recentBorrowings' => $recentBorrowings,
            'overdueBorrowings' => $overdueBorrowings,
            'categoriesSummary' => $categoriesSummary,
            'monthlyTrend' => $monthlyTrend,
            'topBooks' => $topBooks,
            'topBorrowers' => $topBorrowers,
            'dailyFineRate' => (float) $settings['daily_fine_rate'],
        ]);
    }
}
