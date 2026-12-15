<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Modules\Identity\Models\User;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'brand' => [
                'name' => config('brand.name'),
                'publisher' => config('brand.publisher'),
                'signature' => config('brand.signature'),
                'tagline' => config('brand.tagline'),
            ],
            'app' => [
                'name' => config('app.name'),
                'locale' => app()->getLocale(),
                'timezone' => config('app.timezone'),
                'currency' => config('ecomtrans.default_currency'),
                'demo' => (bool) config('ecomtrans.demo.enabled'),
            ],
            'auth' => [
                'user' => fn (): ?array => $this->user($request),
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'status' => fn () => $request->session()->get('status'),
                'warning' => fn () => $request->session()->get('warning'),
            ],
        ];
    }

    /**
     * Données publiques de l'utilisateur connecté (aucun secret, aucun jeton).
     *
     * @return array<string, mixed>|null
     */
    private function user(Request $request): ?array
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return null;
        }

        return [
            'id' => $user->uuid,
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'full_name' => $user->full_name,
            'initials' => mb_strtoupper(mb_substr($user->first_name, 0, 1).mb_substr($user->last_name, 0, 1)),
            'email' => $user->email,
            'avatar_url' => $user->avatar_url,
            'account_type' => $user->account_type->value,
            'account_type_label' => $user->account_type->label(),
            'email_verified' => $user->email === null || $user->email_verified_at !== null,
            'phone_verified' => $user->phone === null || $user->phone_verified_at !== null,
            'two_factor_enabled' => $user->hasTwoFactorEnabled(),
        ];
    }
}
