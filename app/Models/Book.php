<?php

namespace App\Models;

use App\Enums\BorrowingStatus;
use App\Enums\ReservationStatus;
use Database\Factories\BookFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'category_id',
    'isbn',
    'title',
    'author',
    'publisher',
    'published_year',
    'shelf_location',
    'total_copies',
    'available_copies',
    'description',
    'cover_image',
])]
class Book extends Model
{
    /** @use HasFactory<BookFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'published_year' => 'integer',
            'total_copies' => 'integer',
            'available_copies' => 'integer',
        ];
    }

    /**
     * Get the category for this book.
     *
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Get the borrowing records for this book.
     *
     * @return HasMany<Borrowing, $this>
     */
    public function borrowings(): HasMany
    {
        return $this->hasMany(Borrowing::class);
    }

    /**
     * Get the waitlist reservations for this book.
     *
     * @return HasMany<BookReservation, $this>
     */
    public function reservations(): HasMany
    {
        return $this->hasMany(BookReservation::class);
    }

    /**
     * Get the member reviews for this book.
     *
     * @return HasMany<BookReview, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(BookReview::class);
    }

    /**
     * Get wishlist entries for this book.
     *
     * @return HasMany<BookWishlist, $this>
     */
    public function wishlists(): HasMany
    {
        return $this->hasMany(BookWishlist::class);
    }

    /**
     * Determine whether at least one copy is available to borrow.
     */
    public function isAvailable(): bool
    {
        return $this->available_copies > 0;
    }

    /**
     * Count active reservations holding copies in the waitlist queue.
     */
    public function activeReservationsCount(): int
    {
        return $this->reservations()
            ->whereIn('status', [ReservationStatus::Waiting, ReservationStatus::Notified])
            ->count();
    }

    /**
     * Count pending borrow requests awaiting administrator confirmation.
     */
    public function pendingBorrowingsCount(): int
    {
        return $this->borrowings()
            ->where('status', BorrowingStatus::Pending)
            ->count();
    }

    /**
     * Count available copies not claimed by active reservations or pending borrow requests.
     */
    public function unreservedAvailableCopies(): int
    {
        $held = $this->activeReservationsCount() + $this->pendingBorrowingsCount();

        return max(0, $this->available_copies - $held);
    }

    /**
     * Determine whether the specified member is eligible to borrow or confirm a copy.
     */
    public function canBeBorrowedBy(?Member $member, ?int $ignoreBorrowingId = null): bool
    {
        if ($this->available_copies <= 0) {
            return false;
        }

        $notifiedIds = $this->reservations()
            ->where('status', ReservationStatus::Notified)
            ->orderBy('id')
            ->pluck('member_id')
            ->all();

        $pendingQuery = $this->borrowings()
            ->where('status', BorrowingStatus::Pending);

        if ($ignoreBorrowingId !== null) {
            $pendingQuery->where('id', '<', $ignoreBorrowingId);
        }

        $pendingMemberIds = $pendingQuery
            ->orderBy('id')
            ->pluck('member_id')
            ->all();

        if ($ignoreBorrowingId !== null) {
            $confirmQueueCount = count($notifiedIds) + count($pendingMemberIds);

            return $confirmQueueCount < $this->available_copies;
        }

        $waitingIds = $this->reservations()
            ->where('status', ReservationStatus::Waiting)
            ->orderBy('id')
            ->pluck('member_id')
            ->all();

        $queue = array_values(array_merge($notifiedIds, $pendingMemberIds, $waitingIds));

        if (count($queue) < $this->available_copies) {
            return true;
        }

        if (! $member) {
            return false;
        }

        $position = array_search($member->id, $queue, true);

        return $position !== false && $position < $this->available_copies;
    }

    /**
     * Get the public URL for the book cover image.
     */
    public function coverImageUrl(): ?string
    {
        if (! $this->cover_image) {
            return null;
        }

        return '/storage/'.ltrim($this->cover_image, '/');
    }
}
