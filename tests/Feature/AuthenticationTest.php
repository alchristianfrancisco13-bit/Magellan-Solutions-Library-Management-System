<?php

namespace Tests\Feature;

use App\Enums\MemberStatus;
use App\Enums\UserRole;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/client')->assertRedirect('/login');
        $this->get('/books')->assertRedirect('/login');
    }

    public function test_client_can_sign_up_and_linked_member_is_created(): void
    {
        $response = $this->post('/register', [
            'name' => 'Maria Clara',
            'email' => 'maria.clara@example.com',
            'phone' => '0917-555-0199',
            'address' => '12 Intramuros, Manila',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect('/login')
            ->assertSessionHas('success');
        $this->assertGuest();

        $user = User::where('email', 'maria.clara@example.com')->firstOrFail();
        $this->assertSame(UserRole::Client, $user->role);

        $member = Member::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('Maria Clara', $member->name);
        $this->assertSame(MemberStatus::Active, $member->status);

        $this->post('/login', [
            'email' => 'maria.clara@example.com',
            'password' => 'password123',
        ])->assertRedirect('/client');
        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_and_client_redirect_to_their_respective_workspaces_on_login(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);

        $client = User::factory()->create([
            'email' => 'client@example.com',
            'password' => 'password',
        ]);

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect('/');

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();

        $this->post('/login', [
            'email' => $client->email,
            'password' => 'password',
        ])->assertRedirect('/client');
    }
}
