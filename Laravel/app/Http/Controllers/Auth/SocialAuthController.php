<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\SocialAccount;
use App\Models\User;
use App\Services\Tenancy\OrganizationProvisioner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use RuntimeException;

class SocialAuthController extends Controller
{
    public function redirect(): RedirectResponse
    {
        $this->assertGoogleConfigured();

        return Socialite::driver('google')->redirect();
    }

    public function callback(OrganizationProvisioner $organizations): RedirectResponse
    {
        $this->assertGoogleConfigured();
        $identity = Socialite::driver('google')->user();
        if (! $identity->getId() || ! $identity->getEmail() || ! ($identity->user['email_verified'] ?? false)) {
            abort(403, 'A verified Google email address is required.');
        }

        $user = DB::transaction(function () use ($identity, $organizations): User {
            $account = SocialAccount::query()
                ->where('provider', 'google')
                ->where('provider_user_id', $identity->getId())
                ->first();
            if ($account) {
                return $account->user;
            }

            $user = User::query()->where('email', $identity->getEmail())->first();
            if (! $user) {
                $user = User::query()->create([
                    'name' => $identity->getName() ?: Str::before($identity->getEmail(), '@'),
                    'email' => $identity->getEmail(),
                    'password' => Str::random(64),
                    'email_verified_at' => now(),
                ]);
                $organizations->createFor($user);
            } elseif (! $user->hasVerifiedEmail()) {
                abort(403, 'Verify the existing account email before linking Google.');
            }

            $user->socialAccounts()->create([
                'provider' => 'google',
                'provider_user_id' => $identity->getId(),
            ]);

            return $user;
        });

        Auth::login($user, remember: true);
        request()->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    private function assertGoogleConfigured(): void
    {
        if (! config('services.google.client_id') || ! config('services.google.client_secret')) {
            throw new RuntimeException('Google login is not configured. Set GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET.');
        }
    }
}
