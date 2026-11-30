<?php

namespace App\Http\Services\User;

use App\Models\User\User;

class UserNotificationCategorySettingService
{
    private const SHARED_CATEGORIES = [
        'messages' => true,
        'contracts' => true,
        'payments' => true,
        'system' => false,
    ];

    private const ROLE_CATEGORIES = [
        'freelancer' => [
            'job_invites' => true,
            'new_matches' => true,
            'proposal_status' => true,
        ],
        'employer' => [
            'new_proposals' => true,
            'project_activity' => true,
        ],
        'admin' => [],
    ];

    public function getDefaultCategories(string $role): array
    {
        return [
            ...self::SHARED_CATEGORIES,
            ...(self::ROLE_CATEGORIES[$role] ?? []),
        ];
    }

    public function getSettings(User $user): array
    {
        $role = $user->active_role;

        $defaults = $this->getDefaultCategories($role);

        foreach ($defaults as $category => $enabled) {
            $user->notificationCategorySettings()->firstOrCreate(
                [
                    'role' => $role,
                    'category' => $category,
                ],
                [
                    'enabled' => $enabled,
                ]
            );
        }

        $settings = $user->notificationCategorySettings()
            ->where('role', $role)
            ->get()
            ->keyBy('category');

        $categories = collect($defaults)
            ->map(fn($default, $category) => [
                'category' => $category,
                'enabled' => (bool) ($settings->get($category)?->enabled ?? $default),
            ])
            ->values()
            ->all();

        array_unshift($categories, [
            'category' => 'security',
            'enabled' => true,
            'locked' => true,
        ]);

        return [
            'role' => $role,
            'categories' => $categories,
        ];
    }


    public function updateSettings(User $user, array $data): array
    {
        $role = $user->active_role;

        foreach ($data['categories'] as $item) {
            $user->notificationCategorySettings()->updateOrCreate(
                [
                    'role' => $role,
                    'category' => $item['category'],
                ],
                [
                    'enabled' => $item['enabled'],
                ]
            );
        }

        return $this->getSettings($user);
    }

}
