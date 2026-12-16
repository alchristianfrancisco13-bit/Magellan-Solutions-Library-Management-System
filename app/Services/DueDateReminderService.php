<?php

namespace App\Services;

use App\Enums\BorrowingStatus;
use App\Enums\ReservationStatus;
use App\Models\Book;
use App\Models\BookReservation;
use App\Models\Borrowing;
use App\Models\LibrarySetting;
use App\Models\Member;
use App\Notifications\LibraryActivityNotification;
use Illuminate\Database\Eloquent\Builder;

class DueDateReminderService
{
    /**
     * Send due-soon and overdue reminders across all active borrowings.
     *
     * @return array{due_soon: int, overdue: int}
     */
    public function sendAll(): array
    {
        return $this->processQuery(Borrowing::query());
    }

    /**
     * Send due-soon and overdue reminders for a specific library member.
     *
     * @return array{due_soon: int, overdue: int}
     */
    public function sendForMember(?Member $member): array
    {
        if (! $member) {
            return ['due_soon' => 0, 'overdue' => 0];
        }

        return $this->processQuery(
            Borrowing::query()->where('member_id', $member->id),
        );
    }

    /**
     * Notify the next waiting client when an out-of-stock book becomes available.
     */
    public function notifyNextWaitlistedMember(Book $book): ?BookReservation
    {
        if ($book->available_copies <= 0) {
            return null;
        }

        $heldSlots = BookReservation::query()
            ->where('book_id', $book->id)
            ->where('status', ReservationStatus::Notified)
            ->count()
            + Borrowing::query()
                ->where('book_id', $book->id)
                ->where('status', BorrowingStatus::Pending)
                ->count();

        if ($heldSlots >= $book->available_copies) {
            return null;
        }

        /** @var BookReservation|null $nextReservation */
        $nextReservation = BookReservation::query()
            ->with('member.user')
            ->where('book_id', $book->id)
            ->where('status', ReservationStatus::Waiting)
            ->orderBy('id')
            ->first();

        if (! $nextReservation) {
            return null;
        }

        $nextReservation->update([
            'status' => ReservationStatus::Notified,
            'notified_at' => now(),
        ]);

        $clientUser = $nextReservation->member?->user ?? $nextReservation->user;
        if ($clientUser) {
            $clientUser->notify(new LibraryActivityNotification(
                type: 'reservation_available',
                title: 'Reserved Book Available',
                message: sprintf(
                    'Good news! "%s" is now available. You can borrow it from the catalog now.',
                    $book->title,
                ),
                actionUrl: '/client/books/'.$book->id,
                sendEmail: true,
            ));
        }

        return $nextReservation;
    }

    /**
     * Process eligible due-soon (within 2 days) and overdue borrowings.
     *
     * @param  Builder<Borrowing>  $baseQuery
     * @return array{due_soon: int, overdue: int}
     */
    private function processQuery($baseQuery): array
    {
        $today = now()->startOfDay();
        $reminderWindowEnd = $today->copy()->addDays(2)->toDateString();
        $todayDate = $today->toDateString();

        $dueSoonSent = 0;
        $overdueSent = 0;

        $dueSoonLoans = (clone $baseQuery)
            ->with(['book:id,title', 'member.user'])
            ->where('status', BorrowingStatus::Borrowed)
            ->whereNull('due_reminder_sent_at')
            ->whereDate('due_at', '>=', $todayDate)
            ->whereDate('due_at', '<=', $reminderWindowEnd)
            ->get();

        foreach ($dueSoonLoans as $borrowing) {
            $user = $borrowing->member?->user;
            if (! $user) {
                continue;
            }

            $daysLeft = (int) $today->diffInDays($borrowing->due_at->startOfDay());
            $whenText = match ($daysLeft) {
                0 => 'today',
                1 => 'tomorrow',
                default => "in {$daysLeft} days",
            };

            $bookTitle = $borrowing->book?->title ?? $borrowing->book_title ?? 'your book';

            $user->notify(new LibraryActivityNotification(
                type: 'due_soon_reminder',
                title: 'Book Due Soon',
                message: sprintf(
                    'Reminder: "%s" is due %s (%s). Please return or request an extension before the due date.',
                    $bookTitle,
                    $whenText,
                    $borrowing->due_at->toDateString(),
                ),
                actionUrl: '/client/borrowings?status=borrowed',
                borrowingId: $borrowing->id,
                sendEmail: true,
            ));

            $borrowing->forceFill(['due_reminder_sent_at' => now()])->saveQuietly();
            $dueSoonSent++;
        }

        $overdueLoans = (clone $baseQuery)
            ->with(['book:id,title', 'member.user'])
            ->where('status', BorrowingStatus::Borrowed)
            ->whereDate('due_at', '<', $todayDate)
            ->where(function ($query) use ($today): void {
                $query->whereNull('overdue_reminder_sent_at')
                    ->orWhere('overdue_reminder_sent_at', '<', $today);
            })
            ->get();

        foreach ($overdueLoans as $borrowing) {
            $user = $borrowing->member?->user;
            if (! $user) {
                continue;
            }

            $overdueDays = $borrowing->overdueDays();
            $fine = $borrowing->calculateFine();
            $bookTitle = $borrowing->book?->title ?? $borrowing->book_title ?? 'your book';
            $currency = (string) LibrarySetting::current()['currency_symbol'];

            $user->notify(new LibraryActivityNotification(
                type: 'overdue_reminder',
                title: 'Book Overdue Notice',
                message: sprintf(
                    'Overdue Alert: "%s" was due on %s (%d %s overdue). Current penalty: %s%.2f.',
                    $bookTitle,
                    $borrowing->due_at->toDateString(),
                    $overdueDays,
                    $overdueDays === 1 ? 'day' : 'days',
                    $currency,
                    $fine,
                ),
                actionUrl: '/client/fines',
                borrowingId: $borrowing->id,
                sendEmail: true,
            ));

            $borrowing->forceFill(['overdue_reminder_sent_at' => now()])->saveQuietly();
            $overdueSent++;
        }

        return [
            'due_soon' => $dueSoonSent,
            'overdue' => $overdueSent,
        ];
    }
}
