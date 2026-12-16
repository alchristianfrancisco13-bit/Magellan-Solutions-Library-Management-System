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

class LiveStateSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_fetch_live_state(): void
    {
        $this->get('/live-state')->assertRedirect('/login');
        $this->getJson('/live-state')->assertUnauthorized();
    }

    public function test_inertia_page_shares_live_version_matching_live_state_endpoint(): void
    {
        $admin = User::factory()->admin()->create();

        $capturedVersion = null;

        $this->actingAs($admin)
            ->get('/')
            ->assertOk()
            ->assertInertia(function (Assert $page) use (&$capturedVersion): void {
                $page->component('Dashboard')
                    ->has('liveVersion');

                $capturedVersion = $page->toArray()['props']['liveVersion'] ?? null;
            });

        $this->assertNotEmpty($capturedVersion);

        $this->actingAs($admin)
            ->getJson('/live-state')
            ->assertOk()
            ->assertJson([
                'version' => $capturedVersion,
                'unreadCount' => 0,
            ]);
    }

    public function test_live_state_version_and_unread_count_update_across_client_and_admin_actions(): void
    {
        $admin = User::factory()->admin()->create();
        $client = User::factory()->create();
        $member = Member::factory()->create([
            'user_id' => $client->id,
            'name' => $client->name,
            'email' => $client->email,
        ]);
        $book = Book::factory()->create([
            'total_copies' => 3,
            'available_copies' => 3,
        ]);

        $adminInitial = $this->actingAs($admin)
            ->getJson('/live-state')
            ->assertOk()
            ->json();

        $clientInitial = $this->actingAs($client)
            ->getJson('/live-state')
            ->assertOk()
            ->json();

        $this->actingAs($client)
            ->post('/client/borrow', [
                'book_id' => $book->id,
                'borrowed_at' => now()->toDateString(),
                'due_at' => now()->addDays(3)->toDateString(),
                'notes' => 'Live sync check',
            ])
            ->assertRedirect();

        $borrowing = Borrowing::latest('id')->firstOrFail();
        $this->assertSame(BorrowingStatus::Pending, $borrowing->status);

        $adminAfterBorrow = $this->actingAs($admin)
            ->getJson('/live-state')
            ->assertOk()
            ->json();

        $this->assertNotSame($adminInitial['version'], $adminAfterBorrow['version']);
        $this->assertGreaterThan(0, $adminAfterBorrow['unreadCount']);

        $this->actingAs($admin)
            ->patch("/borrowings/{$borrowing->id}/confirm-borrow")
            ->assertRedirect();

        $clientAfterConfirm = $this->actingAs($client)
            ->getJson('/live-state')
            ->assertOk()
            ->json();

        $this->assertNotSame($clientInitial['version'], $clientAfterConfirm['version']);
        $this->assertGreaterThan(0, $clientAfterConfirm['unreadCount']);

        $this->actingAs($client)
            ->post('/notifications/read-all')
            ->assertRedirect();

        $clientAfterRead = $this->actingAs($client)
            ->getJson('/live-state')
            ->assertOk()
            ->json();

        $this->assertNotSame($clientAfterConfirm['version'], $clientAfterRead['version']);
        $this->assertSame(0, $clientAfterRead['unreadCount']);
    }
}
