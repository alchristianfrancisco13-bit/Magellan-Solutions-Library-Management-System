<?php

namespace App\Http\Controllers;

use App\Enums\BorrowingStatus;
use App\Enums\MemberStatus;
use App\Enums\UserRole;
use App\Http\Requests\StoreMemberRequest;
use App\Http\Requests\UpdateMemberRequest;
use App\Models\ActivityLog;
use App\Models\Borrowing;
use App\Models\Member;
use App\Models\User;
use App\Notifications\LibraryActivityNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;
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
            ->with('user:id,email,role,avatar,deactivated_at,email_verified_at')
            ->withCount([
                'borrowings',
                'borrowings as active_borrowings_count' => fn ($query) => $query->whereIn('status', [BorrowingStatus::Borrowed, BorrowingStatus::ReturnRequested]),
            ])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($q) use ($search): void {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('member_code', 'like', "%{$search}%");
                });
            })
            ->when(
                in_array($status, [MemberStatus::Active->value, MemberStatus::Suspended->value, MemberStatus::Deactivated->value], true),
                function ($query) use ($status): void {
                    $query->where('status', $status);
                },
            )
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
                'total_borrowings_count' => $member->borrowings_count,
                'active_borrowings_count' => $member->active_borrowings_count,
                'avatar_url' => $member->user?->avatarUrl(),
                'has_account' => $member->user !== null,
                'email_verified' => $member->user?->email_verified_at !== null,
                'is_admin_account' => $member->user?->isAdmin() ?? false,
                'is_deactivated' => ($member->user?->isDeactivated() ?? false) || $member->status === MemberStatus::Deactivated,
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
            ->with([
                'user:id,avatar',
                'borrowings' => function ($query): void {
                    $query->with('book:id,title,isbn')->latest('id');
                },
            ])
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
                    'avatar_url' => $member->user?->avatarUrl(),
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
        $member->load('user:id,email,role,avatar,deactivated_at,email_verified_at');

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
                'avatar_url' => $member->user?->avatarUrl(),
                'has_account' => $member->user !== null,
                'email_verified' => $member->user?->email_verified_at !== null,
                'is_admin_account' => $member->user?->isAdmin() ?? false,
                'is_deactivated' => ($member->user?->isDeactivated() ?? false) || $member->status === MemberStatus::Deactivated,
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
        $member->loadMissing('user');
        $previousStatus = $member->status->value;
        $newStatus = (string) $request->validated('status');

        if ($newStatus === MemberStatus::Deactivated->value) {
            if ($error = $this->guardManageableAccount($request, $member, 'deactivated')) {
                return redirect()->route('members.index')->with('error', $error);
            }
        }

        DB::transaction(function () use ($member, $newStatus): void {
            $member->update([
                'status' => $newStatus,
            ]);

            if ($member->user) {
                if ($newStatus === MemberStatus::Deactivated->value) {
                    $member->user->forceFill(['deactivated_at' => now()])->save();
                    $member->user->invalidateSessionsAndCodes();
                } elseif ($member->user->isDeactivated()) {
                    $member->user->forceFill(['deactivated_at' => null])->save();
                }
            }
        });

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
     * Deactivate a member account and revoke its active login access.
     */
    public function deactivate(Request $request, Member $member): RedirectResponse
    {
        $member->loadMissing('user');

        if ($error = $this->guardManageableAccount($request, $member, 'deactivated')) {
            return back()->with('error', $error);
        }

        DB::transaction(function () use ($member): void {
            $member->update(['status' => MemberStatus::Deactivated]);

            if ($member->user) {
                $member->user->forceFill(['deactivated_at' => now()])->save();
                $member->user->invalidateSessionsAndCodes();
            }
        });

        ActivityLog::record(
            actor: $request->user(),
            action: 'deactivated',
            subjectType: 'Member',
            subjectId: $member->id,
            subjectLabel: $member->name,
            description: sprintf('Deactivated account for %s (%s).', $member->name, $member->member_code),
            metadata: ['member_code' => $member->member_code],
        );

        return back()->with('success', sprintf('Account for %s has been deactivated.', $member->name));
    }

    /**
     * Reactivate a previously deactivated or suspended member account.
     */
    public function activate(Request $request, Member $member): RedirectResponse
    {
        $member->loadMissing('user');

        DB::transaction(function () use ($member): void {
            $member->update(['status' => MemberStatus::Active]);

            if ($member->user) {
                $member->user->forceFill(['deactivated_at' => null])->save();
            }
        });

        if ($member->user) {
            $member->user->notify(new LibraryActivityNotification(
                type: 'account_reactivated',
                title: 'Account Reactivated',
                message: 'Your library account has been reactivated by an administrator. You may now sign in and borrow books.',
                actionUrl: '/client',
            ));
        }

        ActivityLog::record(
            actor: $request->user(),
            action: 'activated',
            subjectType: 'Member',
            subjectId: $member->id,
            subjectLabel: $member->name,
            description: sprintf('Reactivated account for %s (%s).', $member->name, $member->member_code),
            metadata: ['member_code' => $member->member_code],
        );

        return back()->with('success', sprintf('Account for %s has been reactivated.', $member->name));
    }

    /**
     * Update or provision a client account password for the specified member.
     */
    public function updatePassword(Request $request, Member $member): RedirectResponse
    {
        $member->loadMissing('user');

        if ($error = $this->guardManageableAccount($request, $member, 'password-updated')) {
            return back()->with('error', $error);
        }

        $validated = $request->validate([
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ]);

        /** @var ?User $targetUser */
        $targetUser = null;

        $conflictError = null;

        DB::transaction(function () use ($member, $validated, &$targetUser, &$conflictError): void {
            $user = $member->user;

            if (! $user) {
                $existingByEmail = User::where('email', $member->email)->first();

                if ($existingByEmail) {
                    if ($existingByEmail->isAdmin()) {
                        $conflictError = 'Email belongs to an administrator account and cannot be modified here.';

                        return;
                    }

                    $user = $existingByEmail;
                    $member->update(['user_id' => $user->id]);
                } else {
                    $user = User::create([
                        'name' => $member->name,
                        'email' => $member->email,
                        'role' => UserRole::Client,
                        'password' => $validated['password'],
                    ]);
                    $user->forceFill(['email_verified_at' => now()])->save();
                    $member->update(['user_id' => $user->id]);
                }
            }

            $user->update(['password' => $validated['password']]);
            $user->invalidateSessionsAndCodes();
            $targetUser = $user;
        });

        if ($conflictError !== null) {
            return back()->with('error', $conflictError);
        }

        if ($targetUser) {
            $targetUser->notify(new LibraryActivityNotification(
                type: 'account_password_changed',
                title: 'Password Updated by Administrator',
                message: 'An administrator reset your account password. Please sign in using your new password.',
                actionUrl: '/profile',
            ));
        }

        ActivityLog::record(
            actor: $request->user(),
            action: 'password_updated',
            subjectType: 'Member',
            subjectId: $member->id,
            subjectLabel: $member->name,
            description: sprintf('Updated login password for %s (%s).', $member->name, $member->member_code),
            metadata: ['member_code' => $member->member_code],
        );

        return back()->with('success', sprintf('Account password updated for %s.', $member->name));
    }

    /**
     * Permanently delete the member profile and linked client user account.
     */
    public function destroy(Request $request, Member $member): RedirectResponse
    {
        $member->loadMissing('user');

        if ($error = $this->guardManageableAccount($request, $member, 'deleted')) {
            return redirect()->route('members.index')->with('error', $error);
        }

        $hasActiveBorrowings = $member->borrowings()
            ->whereIn('status', [BorrowingStatus::Pending, BorrowingStatus::Borrowed, BorrowingStatus::ReturnRequested])
            ->exists();

        if ($hasActiveBorrowings) {
            return redirect()->route('members.index')->with('error', 'Cannot delete an account that still has active or pending unreturned books.');
        }

        $memberId = $member->id;
        $memberName = $member->name;
        $memberCode = $member->member_code;

        DB::transaction(function () use ($member): void {
            $linkedUser = $member->user;

            $member->delete();

            if ($linkedUser) {
                if ($linkedUser->avatar) {
                    Storage::disk('public')->delete($linkedUser->avatar);
                }

                $linkedUser->notifications()->delete();
                $linkedUser->invalidateSessionsAndCodes();
                $linkedUser->delete();
            }
        });

        ActivityLog::record(
            actor: $request->user(),
            action: 'deleted',
            subjectType: 'Member',
            subjectId: $memberId,
            subjectLabel: $memberName,
            description: sprintf('Deleted member account %s (%s).', $memberName, $memberCode),
            metadata: ['member_code' => $memberCode],
        );

        return redirect()->route('members.index')->with('success', sprintf('Account for %s has been deleted.', $memberName));
    }

    /**
     * Prevent administrative member-directory actions from altering administrator or self accounts.
     */
    private function guardManageableAccount(Request $request, Member $member, string $actionVerb): ?string
    {
        $user = $member->user;

        if (! $user) {
            return null;
        }

        if ($user->isAdmin() || $user->id === $request->user()?->id) {
            return sprintf('Administrator accounts cannot be %s from the member directory.', $actionVerb);
        }

        return null;
    }
}
