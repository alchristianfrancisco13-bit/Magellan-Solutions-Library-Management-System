<?php

namespace Tests\Feature;

use App\Enums\BorrowingStatus;
use App\Enums\ReservationStatus;
use App\Models\ActivityLog;
use App\Models\Book;
use App\Models\BookReservation;
use App\Models\BookReview;
use App\Models\BookWishlist;
use App\Models\Borrowing;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LibraryExtendedFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_can_reserve_unavailable_book_and_gets_notified_on_return(): void
    {
        $admin = User::factory()->admin()->create();
        $holder = User::factory()->create();
        $holderMember = Member::factory()->create(['user_id' => $holder->id]);

        $waiter = User::factory()->create();
        $waiterMember = Member::factory()->create(['user_id' => $waiter->id]);

        $book = Book::factory()->create([
            'title' => 'Designing Data-Intensive Applications',
            'total_copies' => 1,
            'available_copies' => 0,
        ]);

        $borrowing = Borrowing::factory()->create([
            'book_id' => $book->id,
            'member_id' => $holderMember->id,
            'status' => BorrowingStatus::Borrowed,
        ]);

        $this->actingAs($waiter)
            ->post('/client/books/'.$book->id.'/reserve')
            ->assertRedirect()
            ->assertSessionHas('success');

        $reservation = BookReservation::where('book_id', $book->id)
            ->where('member_id', $waiterMember->id)
            ->firstOrFail();
        $this->assertSame(ReservationStatus::Waiting, $reservation->status);

        $this->actingAs($waiter)
            ->get('/client/reservations')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Client/Reservations')
                ->has('reservations', 1)
                ->where('reservations.0.queue_position', 1)
            );

        $this->actingAs($holder)
            ->patch('/client/borrowings/'.$borrowing->id.'/return')
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->actingAs($admin)
            ->patch('/borrowings/'.$borrowing->id.'/return')
            ->assertRedirect()
            ->assertSessionHas('success');

        $book->refresh();
        $reservation->refresh();
        $this->assertSame(1, $book->available_copies);
        $this->assertSame(ReservationStatus::Notified, $reservation->status);
        $this->assertNotNull($reservation->notified_at);

        $availableNotification = $waiter->notifications()
            ->where('data->type', 'reservation_available')
            ->firstOrFail();

        $this->assertSame(
            'Reserved Book Available',
            $availableNotification->data['title'],
        );

        $this->actingAs($waiter)
            ->post('/client/borrow', ['book_id' => $book->id])
            ->assertRedirect()
            ->assertSessionHas('success');

        $reservation->refresh();
        $this->assertSame(ReservationStatus::Fulfilled, $reservation->status);
    }

    public function test_client_can_request_renewal_and_admin_can_approve_or_decline(): void
    {
        $admin = User::factory()->admin()->create();
        $client = User::factory()->create();
        $member = Member::factory()->create(['user_id' => $client->id]);
        $book = Book::factory()->create(['title' => 'Refactoring']);

        $currentDue = now()->addDays(5)->toDateString();
        $newDue = now()->addDays(12)->toDateString();

        $borrowing = Borrowing::factory()->create([
            'book_id' => $book->id,
            'member_id' => $member->id,
            'borrowed_at' => now()->subDays(5)->toDateString(),
            'due_at' => $currentDue,
            'status' => BorrowingStatus::Borrowed,
        ]);

        $this->actingAs($client)
            ->patch('/client/borrowings/'.$borrowing->id.'/renew', [
                'due_at' => $newDue,
                'reason' => 'Still reading chapters 8-12.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $borrowing->refresh();
        $this->assertSame('requested', $borrowing->renewal_status);
        $this->assertSame($newDue, $borrowing->renewal_requested_due_at->toDateString());

        $this->actingAs($admin)
            ->patch('/borrowings/'.$borrowing->id.'/approve-renewal')
            ->assertRedirect()
            ->assertSessionHas('success');

        $borrowing->refresh();
        $this->assertSame('approved', $borrowing->renewal_status);
        $this->assertSame(1, $borrowing->renewal_count);
        $this->assertSame($newDue, $borrowing->due_at->toDateString());

        $secondDue = now()->addDays(19)->toDateString();
        $this->actingAs($client)
            ->patch('/client/borrowings/'.$borrowing->id.'/renew', ['due_at' => $secondDue])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->actingAs($admin)
            ->patch('/borrowings/'.$borrowing->id.'/reject-renewal')
            ->assertRedirect()
            ->assertSessionHas('success');

        $borrowing->refresh();
        $this->assertSame('rejected', $borrowing->renewal_status);
        $this->assertSame($newDue, $borrowing->due_at->toDateString());
    }

    public function test_client_can_rate_review_and_save_books_to_wishlist(): void
    {
        $client = User::factory()->create();
        $member = Member::factory()->create(['user_id' => $client->id]);
        $book = Book::factory()->create(['title' => 'Clean Code']);

        $this->actingAs($client)
            ->post('/client/books/'.$book->id.'/wishlist')
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('book_wishlists', [
            'book_id' => $book->id,
            'member_id' => $member->id,
        ]);

        $this->get('/client/wishlist')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Client/Wishlist')
                ->has('items', 1)
                ->where('items.0.title', 'Clean Code')
            );

        $this->post('/client/books/'.$book->id.'/reviews', [
            'rating' => 5,
            'comment' => 'Essential read for every software developer.',
        ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $review = BookReview::where('book_id', $book->id)->where('member_id', $member->id)->firstOrFail();
        $this->assertSame(5, $review->rating);

        $this->get('/client/books/'.$book->id)
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Client/BookShow')
                ->where('isWishlisted', true)
                ->where('ratingSummary.average', 5)
                ->where('ratingSummary.count', 1)
                ->has('reviews', 1)
            );

        $this->delete('/client/reviews/'.$review->id)
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(0, BookReview::count());

        $this->post('/client/books/'.$book->id.'/wishlist')
            ->assertRedirect();
        $this->assertSame(0, BookWishlist::count());
    }

    public function test_due_date_reminders_notify_for_due_soon_and_overdue_once_per_day(): void
    {
        $client = User::factory()->create();
        $member = Member::factory()->create(['user_id' => $client->id]);

        $dueSoonBook = Book::factory()->create(['title' => 'Due Tomorrow Book']);
        $overdueBook = Book::factory()->create(['title' => 'Overdue Book']);

        $dueSoonBorrowing = Borrowing::factory()->create([
            'book_id' => $dueSoonBook->id,
            'member_id' => $member->id,
            'borrowed_at' => now()->subDays(13)->toDateString(),
            'due_at' => now()->addDay()->toDateString(),
            'status' => BorrowingStatus::Borrowed,
        ]);

        $overdueBorrowing = Borrowing::factory()->create([
            'book_id' => $overdueBook->id,
            'member_id' => $member->id,
            'borrowed_at' => now()->subDays(17)->toDateString(),
            'due_at' => now()->subDays(3)->toDateString(),
            'status' => BorrowingStatus::Borrowed,
        ]);

        $this->artisan('library:send-due-reminders')->assertExitCode(0);

        $dueSoonBorrowing->refresh();
        $overdueBorrowing->refresh();
        $this->assertNotNull($dueSoonBorrowing->due_reminder_sent_at);
        $this->assertNotNull($overdueBorrowing->overdue_reminder_sent_at);
        $this->assertSame(2, $client->unreadNotifications()->count());

        // Second run on the same day should not duplicate notifications
        $this->artisan('library:send-due-reminders')->assertExitCode(0);
        $this->assertSame(2, $client->unreadNotifications()->count());
    }

    public function test_borrow_limit_and_unpaid_fines_block_new_borrowings_until_paid(): void
    {
        Notification::fake();

        $admin = User::factory()->admin()->create();
        $client = User::factory()->create();
        $member = Member::factory()->create(['user_id' => $client->id]);

        $books = Book::factory()->count(4)->create(['available_copies' => 3]);

        // Test unpaid fine blocks borrowing
        $returnedFineLoan = Borrowing::factory()->create([
            'book_id' => $books[0]->id,
            'member_id' => $member->id,
            'borrowed_at' => now()->subDays(20)->toDateString(),
            'due_at' => now()->subDays(5)->toDateString(),
            'returned_at' => now()->subDays(2)->toDateString(),
            'status' => BorrowingStatus::Returned,
            'fine_amount' => 3.00,
            'fine_paid_at' => null,
        ]);

        $this->actingAs($client)
            ->post('/client/borrow', ['book_id' => $books[1]->id])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(1, Borrowing::count());

        // Admin marks fine paid and downloads receipt PDF
        $this->actingAs($admin)
            ->patch('/borrowings/'.$returnedFineLoan->id.'/pay-fine', ['payment_method' => 'GCash'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $returnedFineLoan->refresh();
        $this->assertTrue($returnedFineLoan->isFinePaid());
        $this->assertSame('GCash', $returnedFineLoan->fine_payment_method);
        $this->assertNotNull($returnedFineLoan->fine_receipt_number);

        $receiptResponse = $this->actingAs($client)->get('/borrowings/'.$returnedFineLoan->id.'/receipt');
        $receiptResponse->assertStatus(200);
        $receiptResponse->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $receiptResponse->getContent());

        // Now test 3-book borrow limit
        $this->actingAs($client);
        foreach ([0, 1, 2] as $index) {
            $this->post('/client/borrow', ['book_id' => $books[$index]->id])
                ->assertRedirect()
                ->assertSessionHas('success');
        }

        // 4th borrow should be rejected due to MAX_ACTIVE_BORROWINGS = 3
        $this->post('/client/borrow', ['book_id' => $books[3]->id])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(3, $member->activeLoansCount());

        // Admin fines page works
        $this->actingAs($admin)
            ->get('/fines?status=paid')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Borrowings/Fines')
                ->has('fines.data', 1)
                ->where('fines.data.0.fine_paid', true)
            );
    }

    public function test_admin_actions_record_activity_logs_and_page_renders(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Audit Admin']);
        $client = User::factory()->create();
        Member::factory()->create(['user_id' => $client->id]);

        $this->actingAs($client)
            ->get('/activity-logs')
            ->assertForbidden();

        $this->actingAs($admin);

        $this->post('/books', [
            'isbn' => '9780596517748',
            'title' => 'JavaScript: The Good Parts',
            'author' => 'Douglas Crockford',
            'total_copies' => 2,
        ])->assertRedirect();

        $book = Book::where('isbn', '9780596517748')->firstOrFail();

        $this->post('/members', [
            'name' => 'Audit Member',
            'email' => 'audit.member@example.com',
            'status' => 'active',
        ])->assertRedirect();

        $createdMember = Member::where('email', 'audit.member@example.com')->firstOrFail();

        $this->put('/members/'.$createdMember->id, ['status' => 'suspended'])->assertRedirect();
        $this->delete('/books/'.$book->id)->assertRedirect();

        $this->assertDatabaseHas('activity_logs', [
            'actor_name' => 'Audit Admin',
            'action' => 'created',
            'subject_type' => 'Book',
            'subject_label' => 'JavaScript: The Good Parts',
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'actor_name' => 'Audit Admin',
            'action' => 'status_updated',
            'subject_type' => 'Member',
            'subject_label' => 'Audit Member',
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'actor_name' => 'Audit Admin',
            'action' => 'deleted',
            'subject_type' => 'Book',
            'subject_label' => 'JavaScript: The Good Parts',
        ]);

        $this->get('/activity-logs')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('ActivityLogs/Index')
                ->where('summary.totalLogs', ActivityLog::count())
            );
    }
}
