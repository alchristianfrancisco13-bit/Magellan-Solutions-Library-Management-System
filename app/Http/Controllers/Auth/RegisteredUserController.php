<?php

namespace App\Http\Controllers\Auth;

use App\Enums\MemberStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Member;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    /**
     * Display the client registration view.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Register');
    }

    /**
     * Handle an incoming client registration request.
     */
    public function store(RegisterRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $user = DB::transaction(function () use ($validated): User {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'role' => UserRole::Client,
                'password' => $validated['password'],
            ]);

            $existingMember = Member::where('email', $validated['email'])
                ->whereNull('user_id')
                ->first();

            if ($existingMember) {
                $existingMember->update([
                    'user_id' => $user->id,
                    'name' => $validated['name'],
                    'phone' => $validated['phone'] ?? $existingMember->phone,
                    'address' => $validated['address'] ?? $existingMember->address,
                ]);
            } else {
                $nextNumber = ((int) Member::max('id')) + 1001;

                Member::create([
                    'user_id' => $user->id,
                    'member_code' => 'LIB-'.str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT),
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'phone' => $validated['phone'] ?? null,
                    'address' => $validated['address'] ?? null,
                    'status' => MemberStatus::Active,
                    'joined_at' => now()->toDateString(),
                ]);
            }

            return $user;
        });

        event(new Registered($user));

        return redirect()->route('login')
            ->with('success', 'Account created successfully. Please sign in to continue.');
    }
}
