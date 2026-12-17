<?php

namespace Tests\Feature;

use App\Enums\BorrowingStatus;
use App\Enums\MemberStatus;
use App\Models\Book;
use App\Models\Borrowing;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MemberManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_members_index_displays_registered_members(): void
    {
        Member::factory()->create(['name' => 'Alice Tester']);

        $response = $this->get('/members');

        $response->assertStatus(200)
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Members/Index')
                ->has('members.data', 1)
                ->where('members.data.0.name', 'Alice Tester')
            );
    }

    public function test_a_member_can_be_registered_updated_and_deleted(): void
    {
        $createResponse = $this->post('/members', [
            'name' => 'Jane Reader',
            'email' => 'jane.reader@example.com',
            'phone' => '0917-123-4567',
            'address' => '100 Library St',
            'status' => MemberStatus::Active->value,
        ]);

        $createResponse->assertRedirect('/members');

        $member = Member::where('email', 'jane.reader@example.com')->firstOrFail();
        $this->assertNotEmpty($member->member_code);

        $updateResponse = $this->put('/members/'.$member->id, [
            'member_code' => 'LIB-CHANGED',
            'name' => 'Jane Reader-Updated',
            'email' => 'changed@example.com',
            'phone' => '0917-999-8888',
            'address' => '200 Library St',
            'status' => MemberStatus::Suspended->value,
            'joined_at' => now()->subYear()->toDateString(),
        ]);

        $updateResponse->assertRedirect('/members');
        $member->refresh();
        $this->assertSame(MemberStatus::Suspended, $member->status);
        $this->assertSame('Jane Reader', $member->name);
        $this->assertSame('jane.reader@example.com', $member->email);
        $this->assertSame('0917-123-4567', $member->phone);
        $this->assertSame('100 Library St', $member->address);

        $deleteResponse = $this->delete('/members/'.$member->id);
        $deleteResponse->assertRedirect('/members');
        $this->assertDatabaseMissing('members', ['id' => $member->id]);
    }

    public function test_member_with_active_borrowings_cannot_be_deleted(): void
    {
        $member = Member::factory()->create();
        Borrowing::factory()->create(['member_id' => $member->id]);

        $response = $this->delete('/members/'.$member->id);

        $response->assertRedirect('/members')
            ->assertSessionHas('error');
        $this->assertDatabaseHas('members', ['id' => $member->id]);
    }

    public function test_admin_can_view_book_borrowers_page_and_member_borrowing_history(): void
    {
        $borrower = Member::factory()->create(['name' => 'Elena Reyes']);
        $nonBorrower = Member::factory()->create(['name' => 'Silent Reader']);
        $book = Book::factory()->create(['title' => 'Clean Code']);

        Borrowing::factory()->create([
            'book_id' => $book->id,
            'member_id' => $borrower->id,
            'borrowed_at' => now()->subDays(18)->toDateString(),
            'due_at' => now()->subDays(4)->toDateString(),
            'status' => BorrowingStatus::Borrowed,
        ]);

        $this->get('/borrowers')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Members/Borrowers')
                ->has('borrowers.data', 1)
                ->where('borrowers.data.0.name', 'Elena Reyes')
                ->where('borrowers.data.0.overdue_loans', 1)
                ->where('borrowers.data.0.loans.0.book_title', 'Clean Code')
                ->where('summary.totalBorrowers', 1)
                ->where('summary.overdueBorrowers', 1)
            );

        $this->get('/borrowers?filter=overdue&search=Clean')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Members/Borrowers')
                ->has('borrowers.data', 1)
                ->where('borrowers.data.0.name', 'Elena Reyes')
            );

        $this->get('/members/'.$borrower->id)
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Members/Show')
                ->where('member.name', 'Elena Reyes')
                ->where('summary.totalLoans', 1)
                ->where('summary.overdueLoans', 1)
                ->has('borrowings', 1)
                ->where('borrowings.0.book_title', 'Clean Code')
            );
    }

    public function test_admin_can_change_member_password_and_provision_account_if_missing(): void
    {
        $client = User::factory()->create(['password' => 'OldPassword123!']);
        $linkedMember = Member::factory()->create([
            'user_id' => $client->id,
            'name' => $client->name,
            'email' => $client->email,
        ]);

        $manualMember = Member::factory()->create([
            'user_id' => null,
            'name' => 'Manual Patron',
            'email' => 'manual.patron@example.com',
        ]);

        $admin = User::factory()->admin()->create();
        $adminMember = Member::factory()->create([
            'user_id' => $admin->id,
            'name' => $admin->name,
            'email' => $admin->email,
        ]);

        $this->patch("/members/{$linkedMember->id}/password", [
            'password' => 'NewClientPass#2026',
            'password_confirmation' => 'NewClientPass#2026',
        ])->assertRedirect()->assertSessionHas('success');

        $client->refresh();
        $this->assertTrue(Hash::check('NewClientPass#2026', $client->password));

        $this->patch("/members/{$manualMember->id}/password", [
            'password' => 'Provisioned#2026',
            'password_confirmation' => 'Provisioned#2026',
        ])->assertRedirect()->assertSessionHas('success');

        $manualMember->refresh();
        $this->assertNotNull($manualMember->user_id);
        $this->assertTrue(Hash::check('Provisioned#2026', $manualMember->user->password));

        $this->patch("/members/{$adminMember->id}/password", [
            'password' => 'ShouldFail#2026',
            'password_confirmation' => 'ShouldFail#2026',
        ])->assertRedirect()->assertSessionHas('error');
    }

    public function test_admin_can_deactivate_reactivate_and_delete_member_account(): void
    {
        $admin = User::factory()->admin()->create();
        $client = User::factory()->create(['password' => 'SecretPass123!']);
        $member = Member::factory()->create([
            'user_id' => $client->id,
            'name' => $client->name,
            'email' => $client->email,
        ]);

        $this->actingAs($admin)
            ->patch("/members/{$member->id}/deactivate")
            ->assertRedirect()
            ->assertSessionHas('success');

        $member->refresh();
        $client->refresh();
        $this->assertSame(MemberStatus::Deactivated, $member->status);
        $this->assertTrue($client->isDeactivated());

        // Active client session is automatically terminated on next request or live poll
        $this->actingAs($client)
            ->getJson('/live-state')
            ->assertUnauthorized();

        $this->actingAs($client)
            ->get('/client')
            ->assertRedirect('/login');

        // Deactivated client cannot sign in again
        $this->post('/login', [
            'email' => $client->email,
            'password' => 'SecretPass123!',
        ])->assertSessionHasErrors('email');

        // Reactivate restores Active standing and allows sign-in flow again
        $this->actingAs($admin)
            ->patch("/members/{$member->id}/activate")
            ->assertRedirect()
            ->assertSessionHas('success');

        $member->refresh();
        $client->refresh();
        $this->assertSame(MemberStatus::Active, $member->status);
        $this->assertFalse($client->isDeactivated());

        $this->actingAs($client)
            ->get('/client')
            ->assertOk();

        // Deleting account removes both member and linked user record
        $this->actingAs($admin)
            ->delete("/members/{$member->id}")
            ->assertRedirect('/members')
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('members', ['id' => $member->id]);
        $this->assertDatabaseMissing('users', ['id' => $client->id]);
    }

    public function test_members_pages_expose_member_profile_avatar_and_details(): void
    {
        $client = User::factory()->create([
            'name' => 'Clara Santos',
            'email' => 'clara.santos@example.com',
            'avatar' => 'avatars/clara-avatar.png',
        ]);
        $member = Member::factory()->create([
            'user_id' => $client->id,
            'name' => 'Clara Santos',
            'email' => 'clara.santos@example.com',
            'phone' => '0917-222-3333',
            'address' => '240 Ayala Ave, Makati',
        ]);
        Borrowing::factory()->create([
            'member_id' => $member->id,
            'status' => BorrowingStatus::Borrowed,
        ]);

        $this->get('/members')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Members/Index')
                ->where('members.data.0.name', 'Clara Santos')
                ->where('members.data.0.address', '240 Ayala Ave, Makati')
                ->where('members.data.0.avatar_url', '/storage/avatars/clara-avatar.png')
                ->where('members.data.0.has_account', true)
                ->where('members.data.0.email_verified', true)
                ->where('members.data.0.total_borrowings_count', 1)
            );

        $this->get("/members/{$member->id}")
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Members/Show')
                ->where('member.avatar_url', '/storage/avatars/clara-avatar.png')
                ->where('member.address', '240 Ayala Ave, Makati')
                ->where('member.has_account', true)
                ->where('member.email_verified', true)
            );

        $this->get('/borrowers')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Members/Borrowers')
                ->where('borrowers.data.0.avatar_url', '/storage/avatars/clara-avatar.png')
            );
    }
}
