<?php

namespace App\Http\Middleware;

use App\Http\Controllers\Auth\PasswordResetLinkController;
use Illuminate\Foundation\Inspiring;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Middleware;
use Tighten\Ziggy\Ziggy;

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
            'name' => config('app.name'),
            'supportEmail' => config('app.support_email'),
            'canResetPassword' => fn () => Route::has('password.request') && PasswordResetLinkController::isEmailResetEnabled(),
            'quote' => function () {
                [$message, $author] = str(Inspiring::quotes()->random())->explode('-');

                return ['message' => trim($message), 'author' => trim($author)];
            },
            'auth' => function () use ($request) {
                $user = $request->user();
                if ($user) {
                    $user->loadMissing('roles');
                }

                return [
                    'user' => $user,
                    'role' => $user?->roles->first(),
                    'can' => $this->getUserPermissions($request),
                ];
            },
            'ziggy' => fn () => [
                ...(new Ziggy)->toArray(),
                'location' => $request->url(),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',

            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'info' => fn () => $request->session()->get('info'),
            ],
        ];
    }

    protected function getUserPermissions(Request $request): array
    {
        $user = $request->user();
        if (! $user) {
            return [];
        }

        return $user->getAllPermissions()
            ->pluck('name')
            ->mapWithKeys(fn ($perm) => [$perm => true])
            ->toArray();
    }
}
