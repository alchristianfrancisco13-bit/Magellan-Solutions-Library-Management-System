<?php

namespace Tests\Feature;

use App\Enums\BorrowingStatus;
use App\Models\Book;
use App\Models\Borrowing;
use App\Models\BorrowReturn;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ClientPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_cannot_access_admin_management_routes(): void
    {
        $client = User::factory()->create();
        Member::factory()->create(['user_id' => $client->id]);

        $this->actingAs($client);

        $this->get('/')->assertRedirect('/client');
        $this->get('/books')->assertForbidden();
        $this->get('/books/create')->assertForbidden();
        $this->get('/members')->assertForbidden();
        $this->get('/borrowers')->assertForbidden();
        $this->get('/borrowings')->assertForbidden();
        $this->get('/calendar')->assertForbidden();
        $this->get('/categories')->assertForbidden();
    }

    public function test_client_borrow_request_requires_admin_confirmation_and_shows_optional_message(): void
    {
        $admin = User::factory()->admin()->create();
        $client = User::factory()->create();
        $member = Member::factory()->create(['user_id' => $client->id]);
        $book = Book::factory()->create([
            'title' => 'Clean Architecture',
            'total_copies' => 3,
            'available_copies' => 3,
        ]);

        $this->actingAs($client);

        $this->get('/client')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Client/Catalog')
                ->has('books.data', 1)
                ->where('books.data.0.title', 'Clean Architecture')
            );

        $this->get('/client/books/'.$book->id)
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Client/BookShow')
                ->where('book.title', 'Clean Architecture')
                ->where('existingLoanStatus', null)
            );

        $this->post('/client/borrow', [
            'book_id' => $book->id,
            'notes' => 'I will pick this up at 2 PM.',
        ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $book->refresh();
        $this->assertSame(3, $book->available_copies);

        $borrowing = Borrowing::where('book_id', $book->id)
            ->where('member_id', $member->id)
            ->firstOrFail();
        $this->assertSame(BorrowingStatus::Pending, $borrowing->status);
        $this->assertSame('Clean Architecture', $borrowing->book_title);
        $this->assertSame($member->name, $borrowing->member_name);
        $this->assertSame('I will pick this up at 2 PM.', $borrowing->notes);

        $this->assertSame(1, $client->unreadNotifications()->count());
        $this->assertSame(1, $admin->unreadNotifications()->count());
        $this->assertStringContainsString(
            'I will pick this up at 2 PM.',
            $admin->notifications()->first()->data['message'],
        );

        $this->post('/client/borrow', ['book_id' => $book->id])
            ->assertSessionHas('error');

        $this->patch('/client/borrowings/'.$borrowing->id.'/return')
            ->assertSessionHas('error');

        $this->actingAs($admin)
            ->get('/borrowings?status=pending')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Borrowings/Index')
                ->where('borrowings.data.0.notes', 'I will pick this up at 2 PM.')
            );

        $this->actingAs($admin)
            ->patch('/borrowings/'.$borrowing->id.'/confirm-borrow')
            ->assertRedirect()
            ->assertSessionHas('success');

        $borrowing->refresh();
        $book->refresh();
        $this->assertSame(BorrowingStatus::Borrowed, $borrowing->status);
        $this->assertSame(2, $book->available_copies);
        $this->assertSame(0, $admin->unreadNotifications()->count());
        $this->assertSame(2, $client->unreadNotifications()->count());

        Storage::fake('public');

        $this->actingAs($client)
            ->patch('/client/borrowings/'.$borrowing->id.'/return')
            ->assertSessionHasErrors('return_proof_image');

        $proofImage = UploadedFile::fake()->image('returned-book.jpg');

        $this->actingAs($client)
            ->patch('/client/borrowings/'.$borrowing->id.'/return', [
                'return_proof_image' => $proofImage,
                'return_notes' => 'Placed on desk, cover intact.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $borrowing->refresh();
        $book->refresh();
        $this->assertSame(BorrowingStatus::ReturnRequested, $borrowing->status);
        $this->assertNotNull($borrowing->return_requested_at);
        $this->assertNotNull($borrowing->return_proof_image);
        $this->assertSame('Placed on desk, cover intact.', $borrowing->return_notes);
        Storage::disk('public')->assertExists($borrowing->return_proof_image);
        $this->assertSame(2, $book->available_copies);

        $this->assertDatabaseHas('borrow_returns', [
            'borrowing_id' => $borrowing->id,
            'book_id' => $book->id,
            'book_title' => 'Clean Architecture',
            'member_id' => $member->id,
            'member_name' => $member->name,
            'requested_by_user_id' => $client->id,
            'confirmed_by_user_id' => null,
            'return_proof_image' => $borrowing->return_proof_image,
            'return_notes' => 'Placed on desk, cover intact.',
            'status' => BorrowingStatus::ReturnRequested->value,
        ]);

        $this->actingAs($admin)
            ->get('/borrowings?status=return_requested')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page): Assert => $page
                ->where('borrowings.data.0.return_proof_url', $borrowing->returnProofUrl())
                ->where('borrowings.data.0.return_notes', 'Placed on desk, cover intact.')
            );

        $this->actingAs($client)
            ->patch('/client/borrowings/'.$borrowing->id.'/return')
            ->assertSessionHas('error');

        $this->actingAs($client)
            ->get('/client/borrowings')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Client/Borrowings')
                ->has('borrowings.data', 1)
                ->where('summary.pendingReturnCount', 1)
            );
    }

    public function test_client_cannot_return_another_clients_borrowing_and_admin_confirms_return(): void
    {
        $owner = User::factory()->create();
        $ownerMember = Member::factory()->create(['user_id' => $owner->id]);

        $otherClient = User::factory()->create();
        Member::factory()->create(['user_id' => $otherClient->id]);

        $admin = User::factory()->admin()->create();

        $book = Book::factory()->create([
            'total_copies' => 2,
            'available_copies' => 1,
        ]);

        $borrowing = Borrowing::factory()->create([
            'book_id' => $book->id,
            'member_id' => $ownerMember->id,
        ]);

        Storage::fake('public');

        $this->actingAs($otherClient)
            ->patch('/client/borrowings/'.$borrowing->id.'/return')
            ->assertForbidden();

        $badProof = UploadedFile::fake()->image('blurry.png');

        $this->actingAs($owner)
            ->patch('/client/borrowings/'.$borrowing->id.'/return', [
                'return_proof_image' => $badProof,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $badProofPath = $borrowing->fresh()->return_proof_image;
        Storage::disk('public')->assertExists($badProofPath);

        $this->actingAs($admin)
            ->patch('/borrowings/'.$borrowing->id.'/reject-return', [
                'reason' => 'Photo is blurry, please retake.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        Storage::disk('public')->assertMissing($badProofPath);
        $this->assertSame(BorrowingStatus::Borrowed, $borrowing->fresh()->status);
        $this->assertNull($borrowing->fresh()->return_proof_image);
        $this->assertSame('Photo is blurry, please retake.', $borrowing->fresh()->decline_reason);

        $this->actingAs($owner)
            ->get('/client/borrowings?status=borrowed')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page): Assert => $page
                ->where('borrowings.data.0.decline_reason', 'Photo is blurry, please retake.')
            );

        $clearProof = UploadedFile::fake()->image('clear-proof.jpg');

        $this->actingAs($owner)
            ->patch('/client/borrowings/'.$borrowing->id.'/return', [
                'return_proof_image' => $clearProof,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertNull($borrowing->fresh()->decline_reason);

        $this->assertSame(3, $owner->unreadNotifications()->count());
        $this->assertSame(1, $admin->unreadNotifications()->count());

        $this->actingAs($admin)
            ->patch('/borrowings/'.$borrowing->id.'/return')
            ->assertRedirect()
            ->assertSessionHas('success');

        $borrowing->refresh();
        $book->refresh();
        $this->assertSame(BorrowingStatus::Returned, $borrowing->status);
        $this->assertSame(2, $book->available_copies);

        $borrowReturn = BorrowReturn::where('borrowing_id', $borrowing->id)->firstOrFail();
        $this->assertSame(BorrowingStatus::Returned, $borrowReturn->status);
        $this->assertSame($book->title, $borrowReturn->book_title);
        $this->assertSame($ownerMember->name, $borrowReturn->member_name);
        $this->assertSame($owner->id, $borrowReturn->requested_by_user_id);
        $this->assertSame($admin->id, $borrowReturn->confirmed_by_user_id);
        $this->assertSame($borrowing->return_proof_image, $borrowReturn->return_proof_image);
        $this->assertNotNull($borrowReturn->returned_at);

        $this->assertSame(0, $admin->unreadNotifications()->count());
        $this->assertSame(4, $owner->unreadNotifications()->count());

        $this->actingAs($owner)
            ->post('/notifications/read-all')
            ->assertRedirect();

        $this->assertSame(0, $owner->unreadNotifications()->count());
    }

    public function test_suspended_client_cannot_borrow_books(): void
    {
        $client = User::factory()->create();
        Member::factory()->suspended()->create(['user_id' => $client->id]);
        $book = Book::factory()->create(['available_copies' => 2]);

        $this->actingAs($client)
            ->post('/client/borrow', ['book_id' => $book->id])
            ->assertSessionHas('error');

        $this->assertSame(0, Borrowing::count());
    }

    public function test_client_can_pick_custom_borrow_and_due_dates_from_calendar(): void
    {
        $admin = User::factory()->admin()->create();
        $client = User::factory()->create();
        Member::factory()->create(['user_id' => $client->id]);
        $book = Book::factory()->create(['available_copies' => 2]);

        $borrowedAt = now()->addDays(2)->toDateString();
        $dueAt = now()->addDays(4)->toDateString();

        $this->actingAs($client)
            ->post('/client/borrow', [
                'book_id' => $book->id,
                'borrowed_at' => now()->subDay()->toDateString(),
                'due_at' => $dueAt,
            ])
            ->assertSessionHasErrors('borrowed_at');

        $this->actingAs($client)
            ->post('/client/borrow', [
                'book_id' => $book->id,
                'borrowed_at' => $borrowedAt,
                'due_at' => now()->addDay()->toDateString(),
            ])
            ->assertSessionHasErrors('due_at');

        $this->actingAs($client)
            ->post('/client/borrow', [
                'book_id' => $book->id,
                'borrowed_at' => $borrowedAt,
                'due_at' => now()->addDays(6)->toDateString(),
            ])
            ->assertSessionHasErrors('due_at');

        $this->actingAs($client)
            ->post('/client/borrow', [
                'book_id' => $book->id,
                'borrowed_at' => $borrowedAt,
                'due_at' => $dueAt,
                'notes' => 'Picking up in two days.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $borrowing = Borrowing::firstOrFail();
        $this->assertSame($borrowedAt, $borrowing->borrowed_at->toDateString());
        $this->assertSame($dueAt, $borrowing->due_at->toDateString());

        $this->actingAs($admin)
            ->patch('/borrowings/'.$borrowing->id.'/confirm-borrow')
            ->assertRedirect()
            ->assertSessionHas('success');

        $borrowing->refresh();
        $this->assertSame(BorrowingStatus::Borrowed, $borrowing->status);
        $this->assertSame($borrowedAt, $borrowing->borrowed_at->toDateString());
        $this->assertSame($dueAt, $borrowing->due_at->toDateString());
    }

    public function test_client_can_view_my_fines_and_faqs(): void
    {
        $client = User::factory()->create();
        $otherClient = User::factory()->create();
        $member = Member::factory()->create(['user_id' => $client->id]);
        $otherMember = Member::factory()->create(['user_id' => $otherClient->id]);

        $overdueBook = Book::factory()->create(['title' => 'Overdue Book']);
        $returnedLateBook = Book::factory()->create(['title' => 'Returned Late Book']);
        $onTimeBook = Book::factory()->create(['title' => 'On Time Book']);
        $otherBook = Book::factory()->create(['title' => 'Other Member Fine Book']);

        Borrowing::factory()->create([
            'book_id' => $overdueBook->id,
            'member_id' => $member->id,
            'borrowed_at' => now()->subDays(20)->toDateString(),
            'due_at' => now()->subDays(3)->toDateString(),
            'status' => BorrowingStatus::Borrowed,
            'fine_amount' => 0,
        ]);

        Borrowing::factory()->create([
            'book_id' => $returnedLateBook->id,
            'member_id' => $member->id,
            'borrowed_at' => now()->subDays(30)->toDateString(),
            'due_at' => now()->subDays(10)->toDateString(),
            'returned_at' => now()->subDays(6)->toDateString(),
            'status' => BorrowingStatus::Returned,
            'fine_amount' => 4.00,
        ]);

        Borrowing::factory()->create([
            'book_id' => $onTimeBook->id,
            'member_id' => $member->id,
            'borrowed_at' => now()->subDays(5)->toDateString(),
            'due_at' => now()->addDays(5)->toDateString(),
            'status' => BorrowingStatus::Borrowed,
            'fine_amount' => 0,
        ]);

        Borrowing::factory()->create([
            'book_id' => $otherBook->id,
            'member_id' => $otherMember->id,
            'borrowed_at' => now()->subDays(18)->toDateString(),
            'due_at' => now()->subDays(5)->toDateString(),
            'status' => BorrowingStatus::Borrowed,
            'fine_amount' => 0,
        ]);

        $this->actingAs($client);

        $this->get('/client/fines')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Client/Fines')
                ->has('fines.data', 2)
                ->where('summary.accruingCount', 1)
                ->where('summary.accruingTotal', 3)
                ->where('summary.recordedCount', 1)
                ->where('summary.recordedTotal', 4)
                ->where('summary.totalFines', 7)
            );

        $this->get('/client/fines?status=accruing')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Client/Fines')
                ->has('fines.data', 1)
                ->where('fines.data.0.book_title', 'Overdue Book')
                ->where('fines.data.0.overdue_days', 3)
                ->where('fines.data.0.fine_amount', 3)
            );

        $this->get('/client/fines?status=recorded')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Client/Fines')
                ->has('fines.data', 1)
                ->where('fines.data.0.book_title', 'Returned Late Book')
                ->where('fines.data.0.overdue_days', 4)
                ->where('fines.data.0.fine_amount', 4)
            );

        $this->get('/client/faqs')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Client/Faqs')
                ->where('dailyFineRate', fn (int|float $rate): bool => (float) $rate === Borrowing::DAILY_FINE_RATE)
            );
    }
}
