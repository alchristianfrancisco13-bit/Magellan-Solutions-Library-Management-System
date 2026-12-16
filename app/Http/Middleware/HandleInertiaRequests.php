<?php

namespace App\Http\Middleware;

use App\Models\LibrarySetting;
use App\Services\LiveStateService;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'appName' => config('app.name'),
            'auth' => [
                'user' => function () use ($request): ?array {
                    $user = $request->user();

                    if (! $user) {
                        return null;
                    }

                    $user->loadMissing('member:id,user_id,member_code,status');

                    return [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                        'role' => $user->role->value,
                        'avatar_url' => $user->avatarUrl(),
                        'member_code' => $user->member?->member_code,
                        'member_status' => $user->member?->status?->value,
                    ];
                },
            ],
            'librarySettings' => fn (): array => LibrarySetting::current(),
            'notifications' => function () use ($request): array {
                $user = $request->user();

                if (! $user) {
                    return [
                        'unreadCount' => 0,
                        'items' => [],
                    ];
                }

                $items = $user->notifications()
                    ->latest()
                    ->limit(10)
                    ->get()
                    ->map(fn (DatabaseNotification $notification): array => [
                        'id' => $notification->id,
                        'type' => (string) ($notification->data['type'] ?? 'info'),
                        'title' => (string) ($notification->data['title'] ?? 'Notification'),
                        'message' => (string) ($notification->data['message'] ?? ''),
                        'action_url' => (string) ($notification->data['action_url'] ?? '/'),
                        'is_read' => $notification->read_at !== null,
                        'created_at' => $notification->created_at?->diffForHumans() ?? '',
                    ])
                    ->all();

                return [
                    'unreadCount' => $user->unreadNotifications()->count(),
                    'items' => $items,
                ];
            },
            'flash' => [
                'success' => fn (): mixed => $request->session()->get('success'),
                'error' => fn (): mixed => $request->session()->get('error'),
            ],
            'liveVersion' => fn (): ?string => $request->user()
                ? app(LiveStateService::class)->snapshotFor($request->user())['version']
                : null,
        ];
    }
}
