<?php

namespace App\Http\Services\User;

use App\Models\User\User;
use App\Models\User\UserSocialAccount;
use Illuminate\Database\Eloquent\Collection;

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
        return (bool) $user->socialAccounts()
            ->where('provider', $provider)
            ->delete();
    }
}
