<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProfileManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access_profile_page(): void
    {
        $this->get('/profile')->assertRedirect('/login');
    }

    public function test_client_can_view_update_profile_sync_member_and_manage_avatar(): void
    {
        Storage::fake('public');

        $client = User::factory()->create([
            'name' => 'Old Name',
            'email' => 'old@example.com',
        ]);
        $member = Member::factory()->create([
            'user_id' => $client->id,
            'name' => 'Old Name',
            'email' => 'old@example.com',
        ]);

        $this->actingAs($client)
            ->get('/profile')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Profile/Edit')
                ->where('profile.name', 'Old Name')
                ->where('profile.has_member_profile', true)
            );

        $avatar = UploadedFile::fake()->image('avatar.png', 200, 200);

        $this->actingAs($client)
            ->post('/profile', [
                '_method' => 'patch',
                'name' => 'Updated Client Name',
                'email' => 'updated@example.com',
                'phone' => '0917-888-9999',
                'address' => '55 Rizal St, Makati',
                'avatar' => $avatar,
            ])
            ->assertRedirect('/profile')
            ->assertSessionHas('success');

        $client->refresh();
        $member->refresh();

        $this->assertSame('Updated Client Name', $client->name);
        $this->assertSame('updated@example.com', $client->email);
        $this->assertNotNull($client->avatar);
        Storage::disk('public')->assertExists($client->avatar);

        $this->assertSame('Updated Client Name', $member->name);
        $this->assertSame('updated@example.com', $member->email);
        $this->assertSame('0917-888-9999', $member->phone);
        $this->assertSame('55 Rizal St, Makati', $member->address);

        $oldAvatarPath = $client->avatar;

        $this->actingAs($client)
            ->post('/profile', [
                '_method' => 'patch',
                'name' => 'Updated Client Name',
                'email' => 'updated@example.com',
                'remove_avatar' => true,
            ])
            ->assertRedirect('/profile');

        $client->refresh();
        $this->assertNull($client->avatar);
        Storage::disk('public')->assertMissing($oldAvatarPath);
    }

    public function test_admin_can_update_profile_and_password(): void
    {
        $admin = User::factory()->admin()->create([
            'password' => 'old-password',
        ]);

        $this->actingAs($admin)
            ->put('/profile/password', [
                'current_password' => 'wrong-password',
                'password' => 'new-password123',
                'password_confirmation' => 'new-password123',
            ])
            ->assertSessionHasErrors('current_password');

        $this->actingAs($admin)
            ->put('/profile/password', [
                'current_password' => 'old-password',
                'password' => 'new-password123',
                'password_confirmation' => 'new-password123',
            ])
            ->assertRedirect('/profile')
            ->assertSessionHas('success');

        $admin->refresh();
        $this->assertTrue(Hash::check('new-password123', $admin->password));
    }
}
