<?php

namespace Tests\Feature;

use App\Enums\BorrowingStatus;
use App\Models\Book;
use App\Models\Borrowing;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class BorrowingWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_admin_cannot_confirm_return_before_client_requests_return(): void
    {
        $book = Book::factory()->create([
            'total_copies' => 3,
            'available_copies' => 3,
        ]);
        $member = Member::factory()->create();

        $borrowResponse = $this->post('/borrowings', [
            'book_id' => $book->id,
            'member_id' => $member->id,
            'borrowed_at' => now()->toDateString(),
            'due_at' => now()->addDays(3)->toDateString(),
            'notes' => 'Standard checkout',
        ]);

        $borrowResponse->assertRedirect('/borrowings');

        $book->refresh();
        $this->assertSame(2, $book->available_copies);

        $borrowing = Borrowing::firstOrFail();
        $this->assertSame(BorrowingStatus::Borrowed, $borrowing->status);

        $this->patch('/borrowings/'.$borrowing->id.'/return')
            ->assertRedirect()
            ->assertSessionHas('error');

        $borrowing->refresh();
        $book->refresh();
        $this->assertSame(BorrowingStatus::Borrowed, $borrowing->status);
        $this->assertNull($borrowing->returned_at);
        $this->assertSame(2, $book->available_copies);
    }

    public function test_admin_confirms_client_requested_return_using_requested_date_for_fine(): void
    {
        $book = Book::factory()->create([
            'total_copies' => 2,
            'available_copies' => 1,
        ]);
        $borrowing = Borrowing::factory()->create([
            'book_id' => $book->id,
            'borrowed_at' => now()->subDays(20)->toDateString(),
            'due_at' => now()->subDays(6)->toDateString(),
            'return_requested_at' => now()->subDays(2)->toDateString(),
            'status' => BorrowingStatus::ReturnRequested,
        ]);

        $this->patch('/borrowings/'.$borrowing->id.'/return')
            ->assertRedirect()
            ->assertSessionHas('success');

        $borrowing->refresh();
        $book->refresh();

        $this->assertSame(BorrowingStatus::Returned, $borrowing->status);
        $this->assertSame('4.00', $borrowing->fine_amount);
        $this->assertSame(2, $book->available_copies);
    }

    public function test_admin_can_decline_a_pending_borrow_request(): void
    {
        $client = User::factory()->create();
        $member = Member::factory()->create(['user_id' => $client->id]);
        $book = Book::factory()->create([
            'total_copies' => 2,
            'available_copies' => 2,
        ]);

        $borrowing = Borrowing::factory()->create([
            'book_id' => $book->id,
            'member_id' => $member->id,
            'status' => BorrowingStatus::Pending,
            'notes' => 'Needed for weekend project',
        ]);

        $this->patch('/borrowings/'.$borrowing->id.'/reject-borrow', [
            'reason' => 'Copy reserved for faculty review.',
        ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $borrowing->refresh();
        $book->refresh();
        $this->assertSame(BorrowingStatus::Rejected, $borrowing->status);
        $this->assertSame('Copy reserved for faculty review.', $borrowing->decline_reason);
        $this->assertSame(2, $book->available_copies);
        $this->assertSame(1, $client->unreadNotifications()->count());
        $this->assertSame('Borrow Request Declined', $client->notifications()->first()->data['title']);
        $this->assertStringContainsString('Copy reserved for faculty review.', $client->notifications()->first()->data['message']);

        $this->actingAs($client)
            ->get('/client/borrowings?status=rejected')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page): Assert => $page
                ->where('borrowings.data.0.decline_reason', 'Copy reserved for faculty review.')
            );
    }

    public function test_admin_can_view_borrowed_books_and_due_dates_on_calendar(): void
    {
        $book = Book::factory()->create(['title' => 'Domain-Driven Design']);
        $member = Member::factory()->create(['name' => 'Marco Santos']);

        $borrowedAt = now()->startOfMonth()->addDays(2)->toDateString();
        $dueAt = now()->startOfMonth()->addDays(16)->toDateString();

        Borrowing::factory()->create([
            'book_id' => $book->id,
            'member_id' => $member->id,
            'borrowed_at' => $borrowedAt,
            'due_at' => $dueAt,
            'status' => BorrowingStatus::Borrowed,
        ]);

        $this->get('/calendar?month='.now()->format('Y-m'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Borrowings/Calendar')
                ->has('borrowings', 1)
                ->where('borrowings.0.book_title', 'Domain-Driven Design')
                ->where('borrowings.0.borrowed_at', $borrowedAt)
                ->where('borrowings.0.due_at', $dueAt)
                ->where('summary.dueThisMonth', 1)
                ->where('summary.borrowedThisMonth', 1)
            );
    }

    public function test_cannot_borrow_unavailable_book_or_for_suspended_member(): void
    {
        $unavailableBook = Book::factory()->unavailable()->create();
        $availableBook = Book::factory()->create(['available_copies' => 1]);
        $activeMember = Member::factory()->create();
        $suspendedMember = Member::factory()->suspended()->create();

        $unavailableResponse = $this->post('/borrowings', [
            'book_id' => $unavailableBook->id,
            'member_id' => $activeMember->id,
            'borrowed_at' => now()->toDateString(),
            'due_at' => now()->addDays(3)->toDateString(),
        ]);
        $unavailableResponse->assertSessionHasErrors('book_id');

        $exceedsLimitResponse = $this->post('/borrowings', [
            'book_id' => $availableBook->id,
            'member_id' => $activeMember->id,
            'borrowed_at' => now()->toDateString(),
            'due_at' => now()->addDays(4)->toDateString(),
        ]);
        $exceedsLimitResponse->assertSessionHasErrors('due_at');

        $suspendedResponse = $this->post('/borrowings', [
            'book_id' => $availableBook->id,
            'member_id' => $suspendedMember->id,
            'borrowed_at' => now()->toDateString(),
            'due_at' => now()->addDays(3)->toDateString(),
        ]);
        $suspendedResponse->assertSessionHasErrors('member_id');

        $this->assertDatabaseCount('borrowings', 0);
    }
}
