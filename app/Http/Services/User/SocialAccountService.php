<?php

namespace App\Http\Services\User;

use App\Events\User\SocialAccountDisconnected;
use App\Models\User\User;
use App\Models\User\UserSocialAccount;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SocialAccountService
{
    public function getUserSocialAccounts(User $user): Collection
    {
        return $user->socialAccounts;
    }

    public function findByProviderIdentity(
        string $provider,
        string $providerUserId
    ): ?UserSocialAccount {
        return UserSocialAccount::query()
            ->with('user')
            ->where('provider', $provider)
            ->where('provider_user_id', $providerUserId)
            ->first();
    }

    public function connect(
        User $user,
        array $data
    ): UserSocialAccount {
        return $user->socialAccounts()->create([
            'provider' => $data['provider'],
            'provider_user_id' => $data['provider_user_id'],
            'provider_email' => $data['provider_email'] ?? null,
            'provider_name' => $data['provider_name'] ?? null,
            'avatar' => $data['avatar'] ?? null,
        ]);
    }

    public function disconnect(
        User $user,
        string $provider
    ): bool {
        $result = DB::transaction(function () use ($user, $provider) {
            // Lock the user row to prevent concurrent disconnect operations.
            $lockedUser = User::query()
                ->whereKey($user->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Find and lock the requested social account.
            $account = $lockedUser->socialAccounts()
                ->where('provider', $provider)
                ->lockForUpdate()
                ->first();

            if (!$account) {
                return null;
            }

            $hasAlternativeLoginMethod =
                $lockedUser->email_verified_at !== null;

            if (!$hasAlternativeLoginMethod) {
                $connectedAccountsCount = $lockedUser->socialAccounts()
                    ->count();

                if ($connectedAccountsCount <= 1) {
                    throw ValidationException::withMessages([
                        'provider' => [
                            __('errors.connected_account_last_login_method'),
                        ],
                    ]);
                }
            }

            $providerEmail = $account->provider_email;

            if (!$account->delete()) {
                return null;
            }

            return [
                'provider_email' => $providerEmail,
            ];
        });

        if ($result === null) {
            return false;
        }

        event(new SocialAccountDisconnected(
            user: $user,
            provider: $provider,
            providerEmail: $result['provider_email'],
        ));

        return true;
    }
}