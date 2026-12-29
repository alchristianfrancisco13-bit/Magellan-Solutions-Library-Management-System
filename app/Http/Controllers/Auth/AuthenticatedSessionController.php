<?php

namespace App\Http\Controllers\Auth;

use App\Enums\MemberStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Mail\LoginCodeMail;
use App\Models\Book;
use App\Models\Category;
use App\Models\LoginCode;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class AuthenticatedSessionController extends Controller
{
    private const CODE_EXPIRY_MINUTES = 10;

    private const MAX_ATTEMPTS = 5;

    private const CHALLENGE_SESSION_KEY = 'login_challenge';

    /**
     * Display the login view.
     */
    public function create(): Response
    {
        $featuredBooks = Book::query()
            ->with('category:id,name')
            ->orderBy('title')
            ->limit(6)
            ->get()
            ->map(fn (Book $book): array => [
                'id' => $book->id,
                'title' => $book->title,
                'author' => $book->author,
                'category_name' => $book->category?->name,
                'available_copies' => $book->available_copies,
                'total_copies' => $book->total_copies,
                'cover_image_url' => $book->coverImageUrl(),
            ]);

        return Inertia::render('Auth/Login', [
            'featuredBooks' => $featuredBooks,
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'stats' => [
                'titles' => Book::count(),
                'copies' => (int) Book::sum('total_copies'),
                'categories' => Category::count(),
            ],
        ]);
    }

    /**
     * Handle an incoming authentication request.
     * Administrators sign in directly; clients proceed to 2-step email OTP verification.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->only('email', 'password');
        $remember = $request->boolean('remember');

        /** @var ?User $user */
        $user = User::where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check((string) $credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => 'The provided credentials do not match our records.',
            ]);
        }

        $user->loadMissing('member:id,user_id,status');

        if (! $user->isAdmin() && ($user->isDeactivated() || $user->member?->status === MemberStatus::Deactivated)) {
            throw ValidationException::withMessages([
                'email' => 'Your account has been deactivated by an administrator. Please contact the library desk.',
            ]);
        }

        if ($user->isAdmin()) {
            Auth::login($user, $remember);
            $request->session()->regenerate();

            return redirect()->intended(route('dashboard', absolute: false));
        }

        try {
            $this->issueAndSendLoginCode($user, $remember, $request);
        } catch (Throwable $exception) {
            report($exception);
            LoginCode::where('user_id', $user->id)->delete();
            $request->session()->forget(self::CHALLENGE_SESSION_KEY);

            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors([
                    'email' => 'Unable to send the verification code email. Check your MAIL_* SMTP configuration in .env and try again.',
                ]);
        }

        return redirect()
            ->route('login.code')
            ->with('success', sprintf('A 6-digit login code was sent to %s.', $this->maskEmail($user->email)));
    }

    /**
     * Display the 6-digit email verification code challenge page.
     */
    public function showCodeForm(Request $request): Response|RedirectResponse
    {
        $challenge = $request->session()->get(self::CHALLENGE_SESSION_KEY);

        if (! is_array($challenge) || empty($challenge['user_id']) || (int) ($challenge['expires_at'] ?? 0) < now()->timestamp) {
            $this->clearChallenge($request);

            return redirect()
                ->route('login')
                ->with('error', 'Your login verification session expired. Please sign in again.');
        }

        $activeCode = LoginCode::query()
            ->where('user_id', (int) $challenge['user_id'])
            ->latest('id')
            ->first();

        if (! $activeCode || $activeCode->isExpired()) {
            $this->clearChallenge($request);

            return redirect()
                ->route('login')
                ->with('error', 'Your verification code has expired. Please sign in again.');
        }

        return Inertia::render('Auth/VerifyLoginCode', [
            'email' => $this->maskEmail((string) ($challenge['email'] ?? '')),
            'expiresAt' => $activeCode->expires_at->timestamp,
        ]);
    }

    /**
     * Verify the 6-digit email code and complete client authentication.
     */
    public function verifyCode(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'digits:6'],
        ]);

        $challenge = $request->session()->get(self::CHALLENGE_SESSION_KEY);
        if (! is_array($challenge) || empty($challenge['user_id'])) {
            $this->clearChallenge($request);

            return redirect()
                ->route('login')
                ->with('error', 'Your login verification session expired. Please sign in again.');
        }

        $user = User::find((int) $challenge['user_id']);
        $loginCode = $user
            ? LoginCode::where('user_id', $user->id)->latest('id')->first()
            : null;

        if (! $user || ! $loginCode || $loginCode->isExpired()) {
            $this->clearChallenge($request);

            return redirect()
                ->route('login')
                ->with('error', 'Your verification code has expired. Please sign in again.');
        }

        $user->loadMissing('member:id,user_id,status');

        if (! $user->isAdmin() && ($user->isDeactivated() || $user->member?->status === MemberStatus::Deactivated)) {
            $this->clearChallenge($request);

            return redirect()
                ->route('login')
                ->with('error', 'Your account has been deactivated by an administrator.');
        }

        if ($loginCode->attempts >= self::MAX_ATTEMPTS) {
            $this->clearChallenge($request);

            return redirect()
                ->route('login')
                ->with('error', 'Too many incorrect attempts. Please sign in again for a new code.');
        }

        if (! Hash::check((string) $validated['code'], $loginCode->code)) {
            $loginCode->increment('attempts');
            $remaining = max(0, self::MAX_ATTEMPTS - $loginCode->fresh()->attempts);

            throw ValidationException::withMessages([
                'code' => $remaining > 0
                    ? "Invalid verification code. {$remaining} attempt(s) remaining."
                    : 'Invalid verification code. Please resend a new code or sign in again.',
            ]);
        }

        $remember = (bool) ($challenge['remember'] ?? false);

        LoginCode::where('user_id', $user->id)->delete();
        $request->session()->forget(self::CHALLENGE_SESSION_KEY);

        Auth::login($user, $remember);
        $request->session()->regenerate();

        $defaultRoute = $user->isAdmin()
            ? route('dashboard', absolute: false)
            : route('client.catalog', absolute: false);

        return redirect()->intended($defaultRoute);
    }

    /**
     * Generate and email a fresh 6-digit verification code for the active challenge.
     */
    public function resendCode(Request $request): RedirectResponse
    {
        $challenge = $request->session()->get(self::CHALLENGE_SESSION_KEY);
        $user = is_array($challenge) && ! empty($challenge['user_id'])
            ? User::find((int) $challenge['user_id'])
            : null;

        if (! $user) {
            $this->clearChallenge($request);

            return redirect()
                ->route('login')
                ->with('error', 'Your sign-in session expired. Please sign in again.');
        }

        try {
            $this->issueAndSendLoginCode($user, (bool) ($challenge['remember'] ?? false), $request);
        } catch (Throwable $exception) {
            report($exception);

            return back()->with('error', 'Unable to resend verification code email right now. Check SMTP configuration in .env.');
        }

        return back()->with('success', sprintf('A new 6-digit verification code was sent to %s.', $this->maskEmail($user->email)));
    }

    /**
     * Cancel the active OTP login challenge and return to the login form.
     */
    public function cancelCode(Request $request): RedirectResponse
    {
        $this->clearChallenge($request);

        return redirect()->route('login');
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    /**
     * Generate a hashed 6-digit code, email it immediately, and persist the challenge session.
     */
    private function issueAndSendLoginCode(User $user, bool $remember, Request $request): void
    {
        $plainCode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expiresAt = now()->addMinutes(self::CODE_EXPIRY_MINUTES);

        DB::transaction(function () use ($user, $plainCode, $expiresAt): void {
            LoginCode::where('user_id', $user->id)->delete();

            LoginCode::create([
                'user_id' => $user->id,
                'code' => Hash::make($plainCode),
                'expires_at' => $expiresAt,
                'attempts' => 0,
            ]);
        });

        Mail::to($user->email)->send(new LoginCodeMail(
            user: $user,
            code: $plainCode,
            expiresInMinutes: self::CODE_EXPIRY_MINUTES,
        ));

        $request->session()->put(self::CHALLENGE_SESSION_KEY, [
            'user_id' => $user->id,
            'email' => $user->email,
            'remember' => $remember,
            'expires_at' => $expiresAt->timestamp,
        ]);
    }

    /**
     * Remove any active login challenge state and stored codes for the pending user.
     */
    private function clearChallenge(Request $request): void
    {
        $challenge = $request->session()->pull(self::CHALLENGE_SESSION_KEY);

        if (is_array($challenge) && ! empty($challenge['user_id'])) {
            LoginCode::where('user_id', (int) $challenge['user_id'])->delete();
        }
    }

    /**
     * Mask an email address for display on the verification challenge screen.
     */
    private function maskEmail(string $email): string
    {
        if (! str_contains($email, '@')) {
            return $email;
        }

        [$local, $domain] = explode('@', $email, 2);
        $visible = mb_substr($local, 0, min(2, mb_strlen($local)));

        return $visible.'***@'.$domain;
    }
}
