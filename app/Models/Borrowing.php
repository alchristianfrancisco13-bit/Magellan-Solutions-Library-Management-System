<?php

namespace App\Models;

use App\Enums\BorrowingStatus;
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
    'returned_at',
    'status',
    'fine_amount',
    'notes',
])]
class Borrowing extends Model
{
    /** @use HasFactory<BorrowingFactory> */
    use HasFactory;

    public const float DAILY_FINE_RATE = 1.00;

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
            'status' => BorrowingStatus::class,
            'fine_amount' => 'decimal:2',
        ];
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
        return round($this->overdueDays($returnDate) * self::DAILY_FINE_RATE, 2);
    }
}
