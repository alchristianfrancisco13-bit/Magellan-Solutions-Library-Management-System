<?php

namespace App\Http\Controllers;

use App\Enums\BorrowingStatus;
use App\Enums\MemberStatus;
use App\Http\Requests\StoreMemberRequest;
use App\Http\Requests\UpdateMemberRequest;
use App\Models\ActivityLog;
use App\Models\Borrowing;
use App\Models\Member;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MemberController extends Controller
{
    /**
     * Display a paginated listing of members.
     */
    public function index(Request $request): Response
    {
        $search = trim((string) $request->string('search'));
        $status = (string) $request->string('status', 'all');

        $members = Member::query()
            ->withCount([
                'borrowings as active_borrowings_count' => fn ($query) => $query->whereIn('status', [BorrowingStatus::Borrowed, BorrowingStatus::ReturnRequested]),
            ])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($q) use ($search): void {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('member_code', 'like', "%{$search}%");
                });
            })
            ->when(in_array($status, [MemberStatus::Active->value, MemberStatus::Suspended->value], true), function ($query) use ($status): void {
                $query->where('status', $status);
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Member $member): array => [
                'id' => $member->id,
                'member_code' => $member->member_code,
                'name' => $member->name,
                'email' => $member->email,
                'phone' => $member->phone,
                'address' => $member->address,
                'status' => $member->status->value,
                'joined_at' => $member->joined_at->toDateString(),
                'active_borrowings_count' => $member->active_borrowings_count,
            ]);

        return Inertia::render('Members/Index', [
            'members' => $members,
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
        ]);
    }

    /**
     * Display members who have borrowed books along with their loan details.
     */
    public function borrowers(Request $request): Response
    {
        $search = trim((string) $request->string('search'));
        $filter = (string) $request->string('filter', 'all');
        $today = now()->toDateString();

        $borrowers = Member::query()
            ->whereHas('borrowings', function ($query) use ($filter, $today): void {
                $query->when($filter === 'active_loans', fn ($q) => $q->whereIn('status', [BorrowingStatus::Borrowed, BorrowingStatus::ReturnRequested]))
                    ->when($filter === 'pending', fn ($q) => $q->where('status', BorrowingStatus::Pending))
                    ->when($filter === 'returned', fn ($q) => $q->where('status', BorrowingStatus::Returned))
                    ->when($filter === 'overdue', function ($q) use ($today): void {
                        $q->whereIn('status', [BorrowingStatus::Borrowed, BorrowingStatus::ReturnRequested])
                            ->whereDate('due_at', '<', $today);
                    });
            })
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($q) use ($search): void {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('member_code', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhereHas('borrowings', function ($borrowingQuery) use ($search): void {
                            $borrowingQuery->where('book_title', 'like', "%{$search}%")
                                ->orWhereHas('book', function ($bookQuery) use ($search): void {
                                    $bookQuery->where('title', 'like', "%{$search}%")
                                        ->orWhere('isbn', 'like', "%{$search}%");
                                });
                        });
                });
            })
            ->with(['borrowings' => function ($query): void {
                $query->with('book:id,title,isbn')->latest('id');
            }])
            ->withCount([
                'borrowings',
                'borrowings as active_borrowings_count' => fn ($q) => $q->whereIn('status', [BorrowingStatus::Borrowed, BorrowingStatus::ReturnRequested]),
                'borrowings as pending_borrowings_count' => fn ($q) => $q->where('status', BorrowingStatus::Pending),
                'borrowings as returned_borrowings_count' => fn ($q) => $q->where('status', BorrowingStatus::Returned),
                'borrowings as overdue_borrowings_count' => fn ($q) => $q->whereIn('status', [BorrowingStatus::Borrowed, BorrowingStatus::ReturnRequested])->whereDate('due_at', '<', $today),
            ])
            ->orderByDesc('active_borrowings_count')
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString()
            ->through(function (Member $member): array {
                $totalFines = round((float) $member->borrowings->sum(function (Borrowing $borrowing): float {
                    $isActive = in_array($borrowing->status, [BorrowingStatus::Borrowed, BorrowingStatus::ReturnRequested], true);

                    return $isActive ? $borrowing->calculateFine() : (float) $borrowing->fine_amount;
                }), 2);

                $loans = $member->borrowings->map(function (Borrowing $borrowing): array {
                    $isActive = in_array($borrowing->status, [BorrowingStatus::Borrowed, BorrowingStatus::ReturnRequested], true);

                    return [
                        'id' => $borrowing->id,
                        'book_id' => $borrowing->book_id,
                        'book_title' => $borrowing->book?->title ?? $borrowing->book_title ?? 'Unknown Book',
                        'book_isbn' => $borrowing->book?->isbn ?? '',
                        'borrowed_at' => $borrowing->borrowed_at->toDateString(),
                        'due_at' => $borrowing->due_at->toDateString(),
                        'returned_at' => $borrowing->returned_at?->toDateString(),
                        'status' => $borrowing->status->value,
                        'is_overdue' => $borrowing->isOverdue(),
                        'fine' => $isActive ? $borrowing->calculateFine() : (float) $borrowing->fine_amount,
                    ];
                })->values()->all();

                return [
                    'id' => $member->id,
                    'member_code' => $member->member_code,
                    'name' => $member->name,
                    'email' => $member->email,
                    'phone' => $member->phone,
                    'status' => $member->status->value,
                    'total_loans' => $member->borrowings_count,
                    'active_loans' => $member->active_borrowings_count,
                    'pending_loans' => $member->pending_borrowings_count,
                    'overdue_loans' => $member->overdue_borrowings_count,
                    'returned_loans' => $member->returned_borrowings_count,
                    'total_fines' => $totalFines,
                    'loans' => $loans,
                ];
            });

        return Inertia::render('Members/Borrowers', [
            'borrowers' => $borrowers,
            'summary' => [
                'totalBorrowers' => Member::whereHas('borrowings')->count(),
                'activeBorrowers' => Member::whereHas('borrowings', fn ($q) => $q->whereIn('status', [BorrowingStatus::Borrowed, BorrowingStatus::ReturnRequested]))->count(),
                'overdueBorrowers' => Member::whereHas('borrowings', fn ($q) => $q->whereIn('status', [BorrowingStatus::Borrowed, BorrowingStatus::ReturnRequested])->whereDate('due_at', '<', $today))->count(),
                'totalActiveLoans' => Borrowing::whereIn('status', [BorrowingStatus::Borrowed, BorrowingStatus::ReturnRequested])->count(),
            ],
            'filters' => [
                'search' => $search,
                'filter' => $filter,
            ],
        ]);
    }

    /**
     * Display the specified member profile and full borrowing history.
     */
    public function show(Member $member): Response
    {
        $borrowings = $member->borrowings()
            ->with('book:id,title,author,isbn,shelf_location')
            ->latest('id')
            ->get()
            ->map(function (Borrowing $borrowing): array {
                $isActive = in_array($borrowing->status, [BorrowingStatus::Borrowed, BorrowingStatus::ReturnRequested], true);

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
                    'is_overdue' => $borrowing->isOverdue(),
                    'notes' => $borrowing->notes,
                    'fine' => $isActive ? $borrowing->calculateFine() : (float) $borrowing->fine_amount,
                ];
            });

        return Inertia::render('Members/Show', [
            'member' => [
                'id' => $member->id,
                'member_code' => $member->member_code,
                'name' => $member->name,
                'email' => $member->email,
                'phone' => $member->phone,
                'address' => $member->address,
                'status' => $member->status->value,
                'joined_at' => $member->joined_at->toDateString(),
            ],
            'borrowings' => $borrowings->values()->all(),
            'summary' => [
                'totalLoans' => $borrowings->count(),
                'activeLoans' => $borrowings->whereIn('status', [BorrowingStatus::Borrowed->value, BorrowingStatus::ReturnRequested->value])->count(),
                'overdueLoans' => $borrowings->where('is_overdue', true)->count(),
                'totalFines' => round((float) $borrowings->sum('fine'), 2),
            ],
        ]);
    }

    /**
     * Store a newly created member in storage.
     */
    public function store(StoreMemberRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $nextNumber = ((int) Member::max('id')) + 1001;
        $memberCode = trim((string) ($validated['member_code'] ?? ''));

        $member = Member::create([
            ...$validated,
            'member_code' => $memberCode !== '' ? $memberCode : 'LIB-'.str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT),
            'joined_at' => $validated['joined_at'] ?? now()->toDateString(),
        ]);

        ActivityLog::record(
            actor: $request->user(),
            action: 'created',
            subjectType: 'Member',
            subjectId: $member->id,
            subjectLabel: $member->name,
            description: sprintf('Registered member %s (%s) as %s.', $member->name, $member->member_code, $member->status->value),
            metadata: ['member_code' => $member->member_code, 'status' => $member->status->value],
        );

        return redirect()->route('members.index')->with('success', 'Library member registered.');
    }

    /**
     * Update the specified member's standing status in storage.
     */
    public function update(UpdateMemberRequest $request, Member $member): RedirectResponse
    {
        $previousStatus = $member->status->value;
        $newStatus = (string) $request->validated('status');

        $member->update([
            'status' => $newStatus,
        ]);

        ActivityLog::record(
            actor: $request->user(),
            action: 'status_updated',
            subjectType: 'Member',
            subjectId: $member->id,
            subjectLabel: $member->name,
            description: sprintf('Updated member %s (%s) status from %s to %s.', $member->name, $member->member_code, $previousStatus, $newStatus),
            metadata: ['from' => $previousStatus, 'to' => $newStatus],
        );

        return redirect()->route('members.index')->with('success', 'Member status updated successfully.');
    }

    /**
     * Remove the specified member from storage.
     */
    public function destroy(Request $request, Member $member): RedirectResponse
    {
        $hasActiveBorrowings = $member->borrowings()
            ->whereIn('status', [BorrowingStatus::Pending, BorrowingStatus::Borrowed, BorrowingStatus::ReturnRequested])
            ->exists();

        if ($hasActiveBorrowings) {
            return redirect()->route('members.index')->with('error', 'Cannot delete a member who currently has unreturned books.');
        }

        $memberId = $member->id;
        $memberName = $member->name;
        $memberCode = $member->member_code;

        $member->delete();

        ActivityLog::record(
            actor: $request->user(),
            action: 'deleted',
            subjectType: 'Member',
            subjectId: $memberId,
            subjectLabel: $memberName,
            description: sprintf('Removed member %s (%s).', $memberName, $memberCode),
            metadata: ['member_code' => $memberCode],
        );

        return redirect()->route('members.index')->with('success', 'Member removed.');
    }
}
