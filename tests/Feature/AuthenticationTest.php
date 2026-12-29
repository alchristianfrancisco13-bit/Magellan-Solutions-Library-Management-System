<?php

namespace Tests\Feature;

use App\Enums\MemberStatus;
use App\Enums\UserRole;
use App\Mail\LoginCodeMail;
use App\Models\Book;
use App\Models\Category;
use App\Models\LoginCode;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/client')->assertRedirect('/login');
        $this->get('/books')->assertRedirect('/login');
        $this->get('/login/code')->assertRedirect('/login');
    }

    public function test_login_page_includes_public_catalog_preview_props(): void
    {
        $category = Category::factory()->create(['name' => 'Software Engineering']);
        Book::factory()->create([
            'category_id' => $category->id,
            'title' => 'Clean Code',
            'total_copies' => 5,
            'available_copies' => 4,
        ]);

        $this->get('/login')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Auth/Login')
                ->has('featuredBooks', 1)
                ->where('featuredBooks.0.title', 'Clean Code')
                ->has('categories', 1)
                ->where('stats.titles', 1)
                ->where('stats.copies', 5)
                ->where('stats.categories', 1)
            );
    }

    public function test_client_sign_up_and_two_step_email_login_code_flow(): void
    {
        Mail::fake();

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
        ])->assertRedirect('/login/code');

        $this->assertGuest();

        $sentCode = '';
        Mail::assertSent(LoginCodeMail::class, function (LoginCodeMail $mail) use ($user, &$sentCode): bool {
            $sentCode = $mail->code;

            return $mail->hasTo($user->email) && strlen($mail->code) === 6;
        });

        $this->get('/login/code')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Auth/VerifyLoginCode')
                ->where('email', 'ma***@example.com')
            );

        $this->post('/login/code', [
            'code' => '000000',
        ])->assertSessionHasErrors('code');
        $this->assertGuest();

        $this->post('/login/code', [
            'code' => $sentCode,
        ])->assertRedirect('/client');

        $this->assertAuthenticatedAs($user);
        $this->assertSame(0, LoginCode::where('user_id', $user->id)->count());
    }

    public function test_admin_signs_in_directly_while_client_can_resend_or_cancel_code(): void
    {
        Mail::fake();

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
        $this->assertAuthenticatedAs($admin);
        Mail::assertNotSent(LoginCodeMail::class);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();

        $this->post('/login', [
            'email' => $client->email,
            'password' => 'password',
        ])->assertRedirect('/login/code');
        $this->assertGuest();

        $this->post('/login/code/resend')
            ->assertRedirect()
            ->assertSessionHas('success');

        $latestCode = '';
        Mail::assertSent(LoginCodeMail::class, 2);
        Mail::assertSent(LoginCodeMail::class, function (LoginCodeMail $mail) use ($client, &$latestCode): bool {
            if ($mail->hasTo($client->email)) {
                $latestCode = $mail->code;

                return true;
            }

            return false;
        });

        $this->post('/login/code', [
            'code' => $latestCode,
        ])->assertRedirect('/client');
        $this->assertAuthenticatedAs($client);

        $this->post('/logout')->assertRedirect('/login');

        $this->post('/login', [
            'email' => $client->email,
            'password' => 'password',
        ])->assertRedirect('/login/code');

        $this->post('/login/code/cancel')->assertRedirect('/login');
        $this->assertSame(0, LoginCode::where('user_id', $client->id)->count());
        $this->get('/login/code')->assertRedirect('/login');
    }

    public function test_expired_login_code_is_rejected_and_clears_challenge(): void
    {
        Mail::fake();

        $client = User::factory()->create([
            'email' => 'expired@example.com',
            'password' => 'password',
        ]);

        $this->post('/login', [
            'email' => $client->email,
            'password' => 'password',
        ])->assertRedirect('/login/code');

        $code = '';
        Mail::assertSent(LoginCodeMail::class, function (LoginCodeMail $mail) use (&$code): bool {
            $code = $mail->code;

            return true;
        });

        LoginCode::where('user_id', $client->id)->update([
            'expires_at' => now()->subMinute(),
        ]);

        $this->post('/login/code', [
            'code' => $code,
        ])
            ->assertRedirect('/login')
            ->assertSessionHas('error');

        $this->assertGuest();
        $this->assertSame(0, LoginCode::where('user_id', $client->id)->count());
    }

    public function test_keep_me_signed_in_issues_remember_cookie_for_admin_and_client(): void
    {
        Mail::fake();

        $admin = User::factory()->admin()->create([
            'email' => 'remember.admin@example.com',
            'password' => 'password',
            'remember_token' => null,
        ]);

        $adminUnchecked = $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
            'remember' => false,
        ]);
        $adminUnchecked->assertRedirect('/');
        $adminUnchecked->assertCookieMissing(Auth::getRecallerName());

        $this->post('/logout')->assertRedirect('/login');

        $adminChecked = $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
            'remember' => true,
        ]);
        $adminChecked->assertRedirect('/');
        $adminChecked->assertCookie(Auth::getRecallerName());
        $this->assertNotNull($admin->fresh()->remember_token);

        $this->post('/logout')->assertRedirect('/login');

        $client = User::factory()->create([
            'email' => 'remember.client@example.com',
            'password' => 'password',
            'remember_token' => null,
        ]);

        $this->post('/login', [
            'email' => $client->email,
            'password' => 'password',
            'remember' => true,
        ])->assertRedirect('/login/code');

        $sentCode = '';
        Mail::assertSent(LoginCodeMail::class, function (LoginCodeMail $mail) use ($client, &$sentCode): bool {
            if ($mail->hasTo($client->email)) {
                $sentCode = $mail->code;

                return true;
            }

            return false;
        });

        $clientVerified = $this->post('/login/code', [
            'code' => $sentCode,
        ]);
        $clientVerified->assertRedirect('/client');
        $clientVerified->assertCookie(Auth::getRecallerName());
        $this->assertNotNull($client->fresh()->remember_token);
    }
}
