<?php

namespace App\Http\Services\User;

use App\Models\User\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class UserPrivacySettingService
{
    private const SHARED_DEFAULTS = [
        'show_online_status' => true,
        'show_last_seen' => false,
        'who_can_message' => 'everyone',
        'allow_attachments' => true,
        'show_reviews' => true,
    ];

    private const ROLE_DEFAULTS = [
        'freelancer' => [
            'profile_visibility' => 'public',
            'allow_search_indexing' => true,
            'show_hourly_rate' => true,
            'show_availability' => true,
            'show_company_profile' => null,
        ],

        'employer' => [
            'profile_visibility' => null,
            'allow_search_indexing' => true,
            'show_hourly_rate' => null,
            'show_availability' => null,
            'show_company_profile' => true,
        ],

        'admin' => [
            'profile_visibility' => null,
            'allow_search_indexing' => false,
            'show_hourly_rate' => null,
            'show_availability' => null,
            'show_company_profile' => null,
        ],
    ];

    private const SHARED_FIELDS = [
        'show_online_status',
        'show_last_seen',
        'who_can_message',
        'allow_attachments',
        'show_reviews',
    ];

    public function getSettings(User $user): array
    {
        $role = $user->active_role;

        $roleDefaults = self::ROLE_DEFAULTS[$role] ?? null;

        if ($roleDefaults === null) {
            throw new InvalidArgumentException('Unsupported active role.');
        }

        $sharedSettings = $user->privacySettings()->firstOrCreate(
            [],
            self::SHARED_DEFAULTS
        );

        $roleSettings = $user->rolePrivacySettings()->firstOrCreate(
            ['role' => $role],
            $roleDefaults
        );

        return [
            'role' => $role,
            'shared' => $sharedSettings,
            'role_settings' => $roleSettings,
        ];
    }

    public function updateSettings(User $user, array $data): array
    {
        $role = $user->active_role;

        $roleDefaults = self::ROLE_DEFAULTS[$role] ?? null;

        if ($roleDefaults === null) {
            throw new InvalidArgumentException('Unsupported active role.');
        }

        return DB::transaction(function () use ($user, $data, $role, $roleDefaults) {

            if (isset($data['shared'])) {
                $sharedData = array_intersect_key(
                    $data['shared'],
                    array_flip(self::SHARED_FIELDS)
                );

                // or we can use this:
                // $sharedData = Arr::only(
                //     $data['shared'],
                //     self::SHARED_FIELDS
                // );

                if (!empty($sharedData)) {
                    $user->privacySettings()->updateOrCreate(
                        [],
                        $sharedData
                    );
                }
            }

            if (isset($data['role_settings'])) {
                $roleFields = array_keys($roleDefaults);

                $roleData = array_intersect_key(
                    $data['role_settings'],
                    array_flip($roleFields)
                );

                // or we can use this
                // $roleData = Arr::only(
                //     $data['role_settings'],
                //     $roleFields
                // );

                if (!empty($roleData)) {
                    $user->rolePrivacySettings()->updateOrCreate(
                        ['role' => $role],
                        $roleData
                    );
                }
            }

            return $this->getSettings($user);
        });
    }
}
