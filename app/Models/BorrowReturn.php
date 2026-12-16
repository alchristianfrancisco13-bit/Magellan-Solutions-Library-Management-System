<?php

namespace App\Models;

use App\Enums\BorrowingStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'borrowing_id',
    'book_id',
    'book_title',
    'member_id',
    'member_name',
    'requested_by_user_id',
    'confirmed_by_user_id',
    'borrowed_at',
    'due_at',
    'return_requested_at',
    'return_proof_image',
    'return_notes',
    'returned_at',
    'status',
    'overdue_days',
    'fine_amount',
    'fine_paid_at',
    'fine_receipt_number',
    'notes',
])]
class BorrowReturn extends Model
{
    /**
     * Automatically sync cached book_title and member_name columns when saving.
     */
    protected static function booted(): void
    {
        static::saving(function (BorrowReturn $borrowReturn): void {
            if ($borrowReturn->book_id && ($borrowReturn->isDirty('book_id') || blank($borrowReturn->book_title))) {
                $borrowReturn->book_title = $borrowReturn->relationLoaded('book')
                    ? $borrowReturn->book?->title
                    : Book::whereKey($borrowReturn->book_id)->value('title');
            }

            if ($borrowReturn->member_id && ($borrowReturn->isDirty('member_id') || blank($borrowReturn->member_name))) {
                $borrowReturn->member_name = $borrowReturn->relationLoaded('member')
                    ? $borrowReturn->member?->name
                    : Member::whereKey($borrowReturn->member_id)->value('name');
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
            'overdue_days' => 'integer',
            'fine_amount' => 'decimal:2',
            'fine_paid_at' => 'datetime',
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
     * Get the parent borrowing record for this return.
     *
     * @return BelongsTo<Borrowing, $this>
     */
    public function borrowing(): BelongsTo
    {
        return $this->belongsTo(Borrowing::class);
    }

    /**
     * Get the book associated with this return.
     *
     * @return BelongsTo<Book, $this>
     */
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    /**
     * Get the member associated with this return.
     *
     * @return BelongsTo<Member, $this>
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /**
     * Get the client user who requested the return.
     *
     * @return BelongsTo<User, $this>
     */
    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by_user_id');
    }

    /**
     * Get the administrator who confirmed the return.
     *
     * @return BelongsTo<User, $this>
     */
    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by_user_id');
    }
}
