<?php

namespace App\Models;

use App\Enums\BorrowingStatus;
use App\Enums\MemberStatus;
use Database\Factories\MemberFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'member_code',
    'name',
    'email',
    'phone',
    'address',
    'status',
    'joined_at',
])]
class Member extends Model
{
    /** @use HasFactory<MemberFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => MemberStatus::class,
            'joined_at' => 'date',
        ];
    }

    /**
     * Get the user account linked to this member.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the borrowing records for this member.
     *
     * @return HasMany<Borrowing, $this>
     */
    public function borrowings(): HasMany
    {
        return $this->hasMany(Borrowing::class);
    }

    /**
     * Get the waitlist reservations placed by this member.
     *
     * @return HasMany<BookReservation, $this>
     */
    public function reservations(): HasMany
    {
        return $this->hasMany(BookReservation::class);
    }

    /**
     * Get the reviews written by this member.
     *
     * @return HasMany<BookReview, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(BookReview::class);
    }

    /**
     * Get the wishlist entries saved by this member.
     *
     * @return HasMany<BookWishlist, $this>
     */
    public function wishlists(): HasMany
    {
        return $this->hasMany(BookWishlist::class);
    }

    /**
     * Determine whether this member is active and allowed to borrow books.
     */
    public function isActive(): bool
    {
        return $this->status === MemberStatus::Active;
    }

    /**
     * Count active or pending borrowings counting against the member's borrow limit.
     */
    public function activeLoansCount(): int
    {
        return $this->borrowings()
            ->whereIn('status', [
                BorrowingStatus::Pending,
                BorrowingStatus::Borrowed,
                BorrowingStatus::ReturnRequested,
            ])
            ->count();
    }

    /**
     * Calculate the total unpaid fine balance (recorded unpaid fines and active overdue accruals).
     */
    public function unpaidFinesTotal(): float
    {
        $returnedUnpaid = (float) $this->borrowings()
            ->where('status', BorrowingStatus::Returned)
            ->where('fine_amount', '>', 0)
            ->whereNull('fine_paid_at')
            ->sum('fine_amount');

        $today = now()->toDateString();
        $activeOverdue = (float) $this->borrowings()
            ->whereIn('status', [BorrowingStatus::Borrowed, BorrowingStatus::ReturnRequested])
            ->whereDate('due_at', '<', $today)
            ->whereNull('fine_paid_at')
            ->get()
            ->sum(fn (Borrowing $borrowing): float => $borrowing->calculateFine());

        return round($returnedUnpaid + $activeOverdue, 2);
    }

    /**
     * Determine whether this member currently owes any unpaid fine balance.
     */
    public function hasUnpaidFines(): bool
    {
        return $this->unpaidFinesTotal() > 0;
    }
}
