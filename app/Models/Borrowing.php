<?php

namespace App\Models;

use App\Enums\BorrowingStatus;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Database\Factories\BorrowingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'book_id',
    'book_title',
    'member_id',
    'member_name',
    'borrowed_at',
    'due_at',
    'return_requested_at',
    'return_proof_image',
    'return_notes',
    'returned_at',
    'status',
    'renewal_status',
    'renewal_requested_due_at',
    'renewal_reason',
    'renewal_count',
    'due_reminder_sent_at',
    'overdue_reminder_sent_at',
    'fine_amount',
    'fine_paid_at',
    'fine_payment_method',
    'fine_payment_proof_image',
    'fine_payment_reference',
    'fine_payment_submitted_at',
    'fine_decline_reason',
    'fine_receipt_number',
    'fine_recorded_by_user_id',
    'notes',
    'decline_reason',
    'renewal_decline_reason',
])]
class Borrowing extends Model
{
    /** @use HasFactory<BorrowingFactory> */
    use HasFactory;

    public const float DAILY_FINE_RATE = 1.00;

    public const int MAX_BORROW_DAYS = 3;

    public const int MAX_ACTIVE_BORROWINGS = 3;

    public const int MAX_RENEWALS = 2;

    public const int DEFAULT_RENEWAL_DAYS = 7;

    /**
     * Determine whether the selected due date exceeds the maximum allowed borrow duration.
     */
    public static function exceedsMaxBorrowDays(string $borrowedAt, string $dueAt): bool
    {
        $start = Carbon::parse($borrowedAt)->startOfDay();
        $end = Carbon::parse($dueAt)->startOfDay();

        return $start->diffInDays($end, false) > self::MAX_BORROW_DAYS;
    }

    /**
     * Automatically sync cached book_title and member_name columns when saving.
     */
    protected static function booted(): void
    {
        static::saving(function (Borrowing $borrowing): void {
            if ($borrowing->book_id && ($borrowing->isDirty('book_id') || blank($borrowing->book_title))) {
                $borrowing->book_title = $borrowing->relationLoaded('book')
                    ? $borrowing->book?->title
                    : Book::whereKey($borrowing->book_id)->value('title');
            }

            if ($borrowing->member_id && ($borrowing->isDirty('member_id') || blank($borrowing->member_name))) {
                $borrowing->member_name = $borrowing->relationLoaded('member')
                    ? $borrowing->member?->name
                    : Member::whereKey($borrowing->member_id)->value('name');
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'borrowed_at' => 'date',
            'due_at' => 'date',
            'return_requested_at' => 'date',
            'returned_at' => 'date',
            'renewal_requested_due_at' => 'date',
            'renewal_count' => 'integer',
            'due_reminder_sent_at' => 'datetime',
            'overdue_reminder_sent_at' => 'datetime',
            'fine_paid_at' => 'datetime',
            'fine_payment_submitted_at' => 'datetime',
            'status' => BorrowingStatus::class,
            'fine_amount' => 'decimal:2',
        ];
    }

    /**
     * Get the public URL for the uploaded return proof photo.
     */
    public function returnProofUrl(): ?string
    {
        if (! $this->return_proof_image) {
            return null;
        }

        return '/storage/'.ltrim($this->return_proof_image, '/');
    }

    /**
     * Get the public URL for the uploaded fine payment receipt image.
     */
    public function finePaymentProofUrl(): ?string
    {
        if (! $this->fine_payment_proof_image) {
            return null;
        }

        return '/storage/'.ltrim($this->fine_payment_proof_image, '/');
    }

    /**
     * Determine whether the client has submitted payment proof awaiting admin verification.
     */
    public function isFinePaymentPending(): bool
    {
        return ! $this->isFinePaid() && $this->fine_payment_submitted_at !== null;
    }

    /**
     * Get the book associated with this borrowing.
     *
     * @return BelongsTo<Book, $this>
     */
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    /**
     * Get the member associated with this borrowing.
     *
     * @return BelongsTo<Member, $this>
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /**
     * Get the return tracking record for this borrowing.
     *
     * @return HasOne<BorrowReturn, $this>
     */
    public function borrowReturn(): HasOne
    {
        return $this->hasOne(BorrowReturn::class);
    }

    /**
     * Get the administrator who recorded the fine payment.
     *
     * @return BelongsTo<User, $this>
     */
    public function fineRecordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'fine_recorded_by_user_id');
    }

    /**
     * Determine whether this borrowing can currently request a due date extension.
     */
    public function canRequestRenewal(): bool
    {
        $maxRenewals = (int) LibrarySetting::current()['max_renewals'];

        return $this->status === BorrowingStatus::Borrowed
            && ($this->renewal_status ?? 'none') !== 'requested'
            && ($this->renewal_count ?? 0) < $maxRenewals
            && ! $this->isOverdue();
    }

    /**
     * Determine whether this borrowing's fine has been paid.
     */
    public function isFinePaid(): bool
    {
        return $this->fine_paid_at !== null;
    }

    /**
     * Determine whether this borrowing currently carries an unpaid fine.
     */
    public function hasUnpaidFine(): bool
    {
        if ($this->isFinePaid()) {
            return false;
        }

        if ($this->status === BorrowingStatus::Returned) {
            return (float) $this->fine_amount > 0;
        }

        if (in_array($this->status, [BorrowingStatus::Borrowed, BorrowingStatus::ReturnRequested], true)) {
            return $this->calculateFine() > 0;
        }

        return false;
    }

    /**
     * Calculate overdue days for a given reference or return date.
     */
    public function overdueDays(?CarbonInterface $referenceDate = null): int
    {
        $date = ($referenceDate ?? $this->return_requested_at ?? now())->startOfDay();
        $due = $this->due_at->startOfDay();

        if ($date->lte($due)) {
            return 0;
        }

        return (int) $due->diffInDays($date);
    }

    /**
     * Determine whether this borrowing is currently overdue.
     */
    public function isOverdue(?CarbonInterface $referenceDate = null): bool
    {
        if (! in_array($this->status, [BorrowingStatus::Borrowed, BorrowingStatus::ReturnRequested], true)) {
            return false;
        }

        $date = ($referenceDate ?? $this->return_requested_at ?? now())->startOfDay();

        return $this->due_at->startOfDay()->lt($date);
    }

    /**
     * Calculate the overdue fine amount for a given return date.
     */
    public function calculateFine(?CarbonInterface $returnDate = null): float
    {
        $rate = (float) LibrarySetting::current()['daily_fine_rate'];

        return round($this->overdueDays($returnDate) * $rate, 2);
    }
}
