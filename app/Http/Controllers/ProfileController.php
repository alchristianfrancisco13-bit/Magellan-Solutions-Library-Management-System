<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePasswordRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Display the authenticated user's profile editor.
     */
    public function edit(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $user->load('member');

        return Inertia::render('Profile/Edit', [
            'profile' => [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role->value,
                'avatar_url' => $user->avatarUrl(),
                'member_code' => $user->member?->member_code,
                'member_status' => $user->member?->status?->value,
                'joined_at' => $user->member?->joined_at?->toDateString(),
                'phone' => $user->member?->phone ?? '',
                'address' => $user->member?->address ?? '',
                'has_member_profile' => $user->member !== null,
            ],
        ]);
    }

    /**
     * Update the authenticated user's profile information and optional avatar.
     */
    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();
        $removeAvatar = $request->boolean('remove_avatar');

        DB::transaction(function () use ($request, $user, $validated, $removeAvatar): void {
            $lockedUser = User::lockForUpdate()->findOrFail($user->id);
            $avatarPath = $lockedUser->avatar;

            if ($request->hasFile('avatar')) {
                if ($avatarPath) {
                    Storage::disk('public')->delete($avatarPath);
                }

                $avatarPath = $request->file('avatar')->store('avatars', 'public');
            } elseif ($removeAvatar && $avatarPath) {
                Storage::disk('public')->delete($avatarPath);
                $avatarPath = null;
            }

            $lockedUser->update([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'avatar' => $avatarPath,
            ]);

            $member = $lockedUser->member;
            if ($member) {
                $member->update([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'phone' => $validated['phone'] ?? $member->phone,
                    'address' => $validated['address'] ?? $member->address,
                ]);
            }
        });

        return redirect()->route('profile.edit')->with('success', 'Profile updated successfully.');
    }

    /**
     * Update the authenticated user's password.
     */
    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $user->update([
            'password' => $request->validated('password'),
        ]);

        return redirect()->route('profile.edit')->with('success', 'Password updated successfully.');
    }
}
