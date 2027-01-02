<?php

namespace Tests\Feature;

use App\Enums\BorrowingStatus;
use App\Enums\ReservationStatus;
use App\Mail\OverdueBookNoticeMail;
use App\Models\ActivityLog;
use App\Models\Book;
use App\Models\BookReservation;
use App\Models\BookReview;
use App\Models\BookWishlist;
use App\Models\Borrowing;
use App\Models\Member;
use App\Models\User;
use App\Notifications\LibraryActivityNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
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

        Storage::fake('public');

        $this->actingAs($holder)
            ->patch('/client/borrowings/'.$borrowing->id.'/return', [
                'return_proof_image' => UploadedFile::fake()->image('proof.jpg'),
            ])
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

    public function test_reserved_book_cannot_be_borrowed_by_other_clients_or_issued_to_others(): void
    {
        $admin = User::factory()->admin()->create();
        $holder = User::factory()->create();
        $holderMember = Member::factory()->create(['user_id' => $holder->id]);

        $waiter = User::factory()->create();
        $waiterMember = Member::factory()->create(['user_id' => $waiter->id]);

        $intruder = User::factory()->create();
        $intruderMember = Member::factory()->create(['user_id' => $intruder->id]);

        $book = Book::factory()->create([
            'title' => 'Reserved Title',
            'total_copies' => 1,
            'available_copies' => 0,
        ]);

        $borrowing = Borrowing::factory()->create([
            'book_id' => $book->id,
            'member_id' => $holderMember->id,
            'status' => BorrowingStatus::Borrowed,
        ]);

        // Waiter reserves while out of stock
        $this->actingAs($waiter)
            ->post('/client/books/'.$book->id.'/reserve')
            ->assertRedirect()
            ->assertSessionHas('success');

        // Holder returns book and Admin confirms return -> available_copies = 1, waiter = Notified
        Storage::fake('public');
        $this->actingAs($holder)->patch('/client/borrowings/'.$borrowing->id.'/return', [
            'return_proof_image' => UploadedFile::fake()->image('reserved-proof.jpg'),
        ]);
        $this->actingAs($admin)->patch('/borrowings/'.$borrowing->id.'/return');

        // Waiter sees can_borrow = true
        $this->actingAs($waiter)
            ->get('/client/books/'.$book->id)
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page): Assert => $page
                ->where('book.can_borrow', true)
                ->where('book.reserved_by_others', false)
            );

        // Intruder sees can_borrow = false and reserved_by_others = true
        $this->actingAs($intruder)
            ->get('/client/books/'.$book->id)
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page): Assert => $page
                ->where('book.can_borrow', false)
                ->where('book.reserved_by_others', true)
            );

        // Intruder cannot borrow a book already reserved by waiter
        $this->actingAs($intruder)
            ->post('/client/borrow', ['book_id' => $book->id])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(0, Borrowing::where('member_id', $intruderMember->id)->count());

        // Admin cannot issue the reserved copy directly to intruder
        $this->actingAs($admin)
            ->post('/borrowings', [
                'book_id' => $book->id,
                'member_id' => $intruderMember->id,
                'borrowed_at' => now()->toDateString(),
                'due_at' => now()->addDays(3)->toDateString(),
            ])
            ->assertSessionHasErrors('book_id');

        // Intruder CAN join waitlist behind waiter (#2) even while 1 copy sits held for waiter
        $this->actingAs($intruder)
            ->post('/client/books/'.$book->id.'/reserve')
            ->assertRedirect()
            ->assertSessionHas('success');

        $intruderReservation = BookReservation::where('book_id', $book->id)
            ->where('member_id', $intruderMember->id)
            ->firstOrFail();
        $this->assertSame(ReservationStatus::Waiting, $intruderReservation->status);

        // Even as #2 in waitlist, intruder still cannot borrow while #1 waiter holds the 1 copy
        $this->actingAs($intruder)
            ->post('/client/borrow', ['book_id' => $book->id])
            ->assertRedirect()
            ->assertSessionHas('error');

        // Waiter submits borrow request (Pending) -> still blocks other clients while Pending admin approval
        $this->actingAs($waiter)
            ->post('/client/borrow', ['book_id' => $book->id])
            ->assertRedirect()
            ->assertSessionHas('success');

        $waiterPending = Borrowing::where('book_id', $book->id)
            ->where('member_id', $waiterMember->id)
            ->where('status', BorrowingStatus::Pending)
            ->firstOrFail();

        $latecomer = User::factory()->create();
        $latecomerMember = Member::factory()->create(['user_id' => $latecomer->id]);

        $this->actingAs($latecomer)
            ->post('/client/borrow', ['book_id' => $book->id])
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertSame(0, Borrowing::where('member_id', $latecomerMember->id)->count());

        // If waiter cancels their pending request, #2 intruder gets automatically notified next
        $this->actingAs($waiter)
            ->patch('/client/borrowings/'.$waiterPending->id.'/cancel')
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(ReservationStatus::Notified, $intruderReservation->fresh()->status);

        $this->actingAs($intruder)
            ->post('/client/borrow', ['book_id' => $book->id])
            ->assertRedirect()
            ->assertSessionHas('success');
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
            ->patch('/borrowings/'.$borrowing->id.'/reject-renewal', [
                'reason' => 'Another member is waiting in queue.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $borrowing->refresh();
        $this->assertSame('rejected', $borrowing->renewal_status);
        $this->assertSame('Another member is waiting in queue.', $borrowing->renewal_decline_reason);
        $this->assertSame($newDue, $borrowing->due_at->toDateString());

        $this->actingAs($client)
            ->get('/client/borrowings')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page): Assert => $page
                ->where('borrowings.data.0.renewal_decline_reason', 'Another member is waiting in queue.')
            );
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
        Mail::fake();

        $client = User::factory()->create(['email' => 'overdue.client@example.com']);
        $member = Member::factory()->create([
            'user_id' => $client->id,
            'email' => 'directory.different@example.com',
        ]);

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

        Mail::assertSent(OverdueBookNoticeMail::class, function (OverdueBookNoticeMail $mail): bool {
            return $mail->hasTo('overdue.client@example.com')
                && $mail->bookTitle === 'Overdue Book'
                && $mail->overdueDays === 3;
        });
        Mail::assertSent(OverdueBookNoticeMail::class, 1);

        // Second run on the same day should not duplicate notifications or emails
        $this->artisan('library:send-due-reminders')->assertExitCode(0);
        $this->assertSame(2, $client->unreadNotifications()->count());
        Mail::assertSent(OverdueBookNoticeMail::class, 1);
    }

    public function test_overdue_borrowing_sends_branded_email_to_directory_only_member(): void
    {
        Mail::fake();

        $admin = User::factory()->admin()->create();
        $directoryMember = Member::factory()->create([
            'user_id' => null,
            'name' => 'Walk-in Patron',
            'email' => 'walkin@example.com',
        ]);
        $book = Book::factory()->create([
            'title' => 'Pragmatic Programmer',
            'author' => 'Andrew Hunt',
        ]);

        $overdueBorrowing = Borrowing::factory()->create([
            'book_id' => $book->id,
            'member_id' => $directoryMember->id,
            'borrowed_at' => now()->subDays(10)->toDateString(),
            'due_at' => now()->subDays(2)->toDateString(),
            'status' => BorrowingStatus::Borrowed,
        ]);

        // Visiting admin borrowings triggers overdue emails automatically
        $this->actingAs($admin)->get('/borrowings')->assertOk();

        $overdueBorrowing->refresh();
        $this->assertNotNull($overdueBorrowing->overdue_reminder_sent_at);

        Mail::assertSent(OverdueBookNoticeMail::class, function (OverdueBookNoticeMail $mail): bool {
            $rendered = $mail->render();

            return $mail->hasTo('walkin@example.com')
                && $mail->recipientName === 'Walk-in Patron'
                && $mail->bookTitle === 'Pragmatic Programmer'
                && $mail->overdueDays === 2
                && str_contains($rendered, 'Overdue Book Notice')
                && str_contains($rendered, 'Pragmatic Programmer');
        });
        Mail::assertSent(OverdueBookNoticeMail::class, 1);

        $activityMail = (new LibraryActivityNotification(
            type: 'due_soon_reminder',
            title: 'Book Due Soon',
            message: 'Reminder: "Pragmatic Programmer" is due tomorrow.',
            actionUrl: '/client/borrowings',
            sendEmail: true,
        ))->toMail($admin);

        $activityHtml = view($activityMail->view, $activityMail->viewData)->render();
        $this->assertStringContainsString('Book Due Soon', $activityHtml);
        $this->assertStringContainsString('Magellan Solutions Library', $activityHtml);
        $this->assertStringContainsString('Pragmatic Programmer', $activityHtml);

        $activityMail = (new \App\Notifications\LibraryActivityNotification(
            type: 'due_soon_reminder',
            title: 'Book Due Soon',
            message: 'Reminder: "Pragmatic Programmer" is due tomorrow.',
            actionUrl: '/client/borrowings',
            sendEmail: true,
        ))->toMail($admin);

        $activityHtml = view($activityMail->view, $activityMail->viewData)->render();
        $this->assertStringContainsString('Book Due Soon', $activityHtml);
        $this->assertStringContainsString('Magellan Solutions Library', $activityHtml);
        $this->assertStringContainsString('Pragmatic Programmer', $activityHtml);
    }

    public function test_borrow_limit_and_unpaid_fines_block_new_borrowings_until_paid(): void
    {
        Notification::fake();
        Storage::fake('public');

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

        // Admin cannot mark fine paid before client submits a payment
        $this->actingAs($admin)
            ->patch('/borrowings/'.$returnedFineLoan->id.'/pay-fine')
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertFalse($returnedFineLoan->fresh()->isFinePaid());

        // Client submits GCash payment first, then admin confirms paid and downloads receipt PDF
        $this->actingAs($client)
            ->post('/client/fines/'.$returnedFineLoan->id.'/pay', [
                'payment_method' => 'GCash',
                'payment_receipt_image' => UploadedFile::fake()->image('gcash.png'),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->actingAs($admin)
            ->patch('/borrowings/'.$returnedFineLoan->id.'/pay-fine')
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

    public function test_client_can_upload_overdue_payment_receipt_and_admin_can_decline_or_confirm(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $client = User::factory()->create();
        $member = Member::factory()->create(['user_id' => $client->id]);
        $otherClient = User::factory()->create();
        Member::factory()->create(['user_id' => $otherClient->id]);

        $book = Book::factory()->create(['title' => 'Domain Modeling']);

        $fineLoan = Borrowing::factory()->create([
            'book_id' => $book->id,
            'member_id' => $member->id,
            'borrowed_at' => now()->subDays(18)->toDateString(),
            'due_at' => now()->subDays(4)->toDateString(),
            'returned_at' => now()->subDay()->toDateString(),
            'status' => BorrowingStatus::Returned,
            'fine_amount' => 3.00,
            'fine_paid_at' => null,
        ]);

        // Other client cannot pay someone else's fine
        $this->actingAs($otherClient)
            ->post('/client/fines/'.$fineLoan->id.'/pay', [
                'payment_method' => 'GCash',
                'payment_receipt_image' => UploadedFile::fake()->image('hack.jpg'),
            ])
            ->assertForbidden();

        // Missing image fails validation
        $this->actingAs($client)
            ->post('/client/fines/'.$fineLoan->id.'/pay', [
                'payment_method' => 'GCash',
            ])
            ->assertSessionHasErrors('payment_receipt_image');

        // Client uploads initial receipt
        $badReceipt = UploadedFile::fake()->image('unclear-gcash.jpg');
        $this->actingAs($client)
            ->post('/client/fines/'.$fineLoan->id.'/pay', [
                'payment_method' => 'GCash',
                'reference_number' => 'GCASH-111222',
                'payment_receipt_image' => $badReceipt,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $fineLoan->refresh();
        $badPath = $fineLoan->fine_payment_proof_image;
        $this->assertNotNull($badPath);
        $this->assertTrue($fineLoan->isFinePaymentPending());
        Storage::disk('public')->assertExists($badPath);

        $this->actingAs($admin)
            ->get('/fines?status=pending_verification')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page): Assert => $page
                ->where('summary.pendingVerificationCount', 1)
                ->where('fines.data.0.fine_payment_reference', 'GCASH-111222')
                ->where('fines.data.0.fine_payment_proof_url', $fineLoan->finePaymentProofUrl())
            );

        // Admin declines unclear receipt with reason
        $this->actingAs($admin)
            ->patch('/borrowings/'.$fineLoan->id.'/reject-fine-payment', [
                'reason' => 'Reference number is cropped out.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $fineLoan->refresh();
        Storage::disk('public')->assertMissing($badPath);
        $this->assertFalse($fineLoan->isFinePaymentPending());
        $this->assertSame('Reference number is cropped out.', $fineLoan->fine_decline_reason);

        $this->actingAs($client)
            ->get('/client/fines?status=unpaid')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page): Assert => $page
                ->where('fines.data.0.fine_decline_reason', 'Reference number is cropped out.')
            );

        // Client re-uploads clear receipt
        $clearReceipt = UploadedFile::fake()->image('clear-gcash.jpg');
        $this->actingAs($client)
            ->post('/client/fines/'.$fineLoan->id.'/pay', [
                'payment_method' => 'GCash',
                'reference_number' => 'GCASH-998877',
                'payment_receipt_image' => $clearReceipt,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $fineLoan->refresh();
        $this->assertNull($fineLoan->fine_decline_reason);
        $this->assertTrue($fineLoan->isFinePaymentPending());

        // Admin verifies & confirms paid -> official receipt PDF issued
        $this->actingAs($admin)
            ->patch('/borrowings/'.$fineLoan->id.'/pay-fine', [
                'payment_method' => 'GCash',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $fineLoan->refresh();
        $this->assertTrue($fineLoan->isFinePaid());
        $this->assertSame('GCASH-998877', $fineLoan->fine_payment_reference);
        $this->assertNotNull($fineLoan->fine_receipt_number);

        $pdfResponse = $this->actingAs($client)->get('/borrowings/'.$fineLoan->id.'/receipt');
        $pdfResponse->assertStatus(200);
        $pdfResponse->assertHeader('content-type', 'application/pdf');
    }

    public function test_client_can_submit_cash_fine_payment_without_receipt_image_and_admin_can_verify_or_decline(): void
    {
        $admin = User::factory()->admin()->create();
        $client = User::factory()->create();
        $member = Member::factory()->create(['user_id' => $client->id]);

        $book = Book::factory()->create(['title' => 'Clean Architecture']);

        $fineLoan = Borrowing::factory()->create([
            'book_id' => $book->id,
            'member_id' => $member->id,
            'borrowed_at' => now()->subDays(12)->toDateString(),
            'due_at' => now()->subDays(3)->toDateString(),
            'returned_at' => now()->toDateString(),
            'status' => BorrowingStatus::Returned,
            'fine_amount' => 300.00,
            'fine_paid_at' => null,
        ]);

        // Non-cash methods still require a receipt photo
        $this->actingAs($client)
            ->post('/client/fines/'.$fineLoan->id.'/pay', [
                'payment_method' => 'Bank Transfer',
            ])
            ->assertSessionHasErrors('payment_receipt_image');

        // Cash payment succeeds without uploading a receipt photo
        $this->actingAs($client)
            ->post('/client/fines/'.$fineLoan->id.'/pay', [
                'payment_method' => 'Cash',
                'reference_number' => 'Will pay at front desk',
                'payment_receipt_image' => null,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $fineLoan->refresh();
        $this->assertSame('Cash', $fineLoan->fine_payment_method);
        $this->assertSame('Will pay at front desk', $fineLoan->fine_payment_reference);
        $this->assertNull($fineLoan->fine_payment_proof_image);
        $this->assertTrue($fineLoan->isFinePaymentPending());

        // Admin sees pending cash payment without proof URL
        $this->actingAs($admin)
            ->get('/fines?status=pending_verification')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page): Assert => $page
                ->where('summary.pendingVerificationCount', 1)
                ->where('fines.data.0.fine_payment_method', 'Cash')
                ->where('fines.data.0.fine_payment_proof_url', null)
            );

        // Admin can decline unpaid cash submission if not yet settled
        $this->actingAs($admin)
            ->patch('/borrowings/'.$fineLoan->id.'/reject-fine-payment', [
                'reason' => 'No cash payment received at desk yet.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $fineLoan->refresh();
        $this->assertFalse($fineLoan->isFinePaymentPending());
        $this->assertSame('No cash payment received at desk yet.', $fineLoan->fine_decline_reason);

        // Admin still cannot mark fine paid while no active client payment is pending
        $this->actingAs($admin)
            ->patch('/borrowings/'.$fineLoan->id.'/pay-fine')
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertFalse($fineLoan->fresh()->isFinePaid());

        // Client submits Cash notice again (without payment_receipt_image key)
        $this->actingAs($client)
            ->post('/client/fines/'.$fineLoan->id.'/pay', [
                'payment_method' => 'Cash',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $fineLoan->refresh();
        $this->assertNull($fineLoan->fine_decline_reason);
        $this->assertTrue($fineLoan->isFinePaymentPending());

        // Admin confirms Cash payment without selecting a method -> receipt issued
        $this->actingAs($admin)
            ->patch('/borrowings/'.$fineLoan->id.'/pay-fine')
            ->assertRedirect()
            ->assertSessionHas('success');

        $fineLoan->refresh();
        $this->assertTrue($fineLoan->isFinePaid());
        $this->assertSame('Cash', $fineLoan->fine_payment_method);
        $this->assertNotNull($fineLoan->fine_receipt_number);

        $pdfResponse = $this->actingAs($client)->get('/borrowings/'.$fineLoan->id.'/receipt');
        $pdfResponse->assertStatus(200);
        $pdfResponse->assertHeader('content-type', 'application/pdf');
    }

    public function test_admin_confirmation_preserves_client_submitted_payment_method(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $client = User::factory()->create();
        $member = Member::factory()->create(['user_id' => $client->id]);
        $book = Book::factory()->create(['title' => 'Refactoring']);

        $gcashLoan = Borrowing::factory()->create([
            'book_id' => $book->id,
            'member_id' => $member->id,
            'borrowed_at' => now()->subDays(10)->toDateString(),
            'due_at' => now()->subDays(2)->toDateString(),
            'returned_at' => now()->toDateString(),
            'status' => BorrowingStatus::Returned,
            'fine_amount' => 200.00,
            'fine_paid_at' => null,
        ]);

        $this->actingAs($client)
            ->post('/client/fines/'.$gcashLoan->id.'/pay', [
                'payment_method' => 'GCash',
                'reference_number' => 'GCASH-555666',
                'payment_receipt_image' => UploadedFile::fake()->image('gcash.png'),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->actingAs($admin)
            ->patch('/borrowings/'.$gcashLoan->id.'/pay-fine', [
                'payment_method' => 'Cash',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $gcashLoan->refresh();
        $this->assertTrue($gcashLoan->isFinePaid());
        $this->assertSame('GCash', $gcashLoan->fine_payment_method);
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

    public function test_client_portal_reflects_admin_configured_daily_fine_rate_and_loan_days(): void
    {
        $admin = User::factory()->admin()->create();
        $client = User::factory()->create();
        Member::factory()->create(['user_id' => $client->id]);
        $book = Book::factory()->create(['total_copies' => 2, 'available_copies' => 2]);

        $this->actingAs($admin)
            ->put('/settings', [
                'library_name' => 'Magellan Solutions Library',
                'library_email' => 'library@magellan-solutions.com',
                'library_phone' => '+63 (02) 8888-5427',
                'library_address' => 'Manila',
                'library_hours' => 'Mon - Fri, 8:00 AM - 6:00 PM',
                'currency_symbol' => '₱',
                'daily_fine_rate' => 100,
                'max_active_borrowings' => 3,
                'default_loan_days' => 2,
                'max_renewals' => 2,
                'default_renewal_days' => 5,
            ])
            ->assertRedirect();

        $this->actingAs($client)
            ->get('/client')
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Client/Catalog')
                ->where('dailyFineRate', 100)
                ->where('defaultLoanDays', 2)
                ->where('librarySettings.daily_fine_rate', 100)
            );

        $this->actingAs($client)
            ->get('/client/books/'.$book->id)
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Client/BookShow')
                ->where('dailyFineRate', 100)
                ->where('defaultLoanDays', 2)
                ->where('librarySettings.daily_fine_rate', 100)
            );

        $this->actingAs($client)
            ->get('/client/faqs')
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Client/Faqs')
                ->where('dailyFineRate', 100)
                ->where('defaultLoanDays', 2)
            );
    }
}
