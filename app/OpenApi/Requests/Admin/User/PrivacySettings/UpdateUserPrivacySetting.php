<?php

namespace App\OpenApi\Requests\Admin\User\PrivacySettings;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: "UpdateUserPrivacySetting",
    properties: [
        new OA\Property(
            property: "shared",
            properties: [
                new OA\Property(property: "show_online_status", type: "boolean", example: true),
                new OA\Property(property: "show_last_seen", type: "boolean", example: false),
                new OA\Property(property: "who_can_message", type: "string", enum: ["everyone", "nobody"], example: "everyone"),
                new OA\Property(property: "allow_attachments", type: "boolean", example: true),
                new OA\Property(property: "show_reviews", type: "boolean", example: true),
            ],
            type: "object"
        ),
        new OA\Property(
            property: "role_settings",
            properties: [
                new OA\Property(property: "profile_visibility", type: "string", enum: ["public", "platform", "private"], example: "public"),
                new OA\Property(property: "allow_search_indexing", type: "boolean", example: true),
                new OA\Property(property: "show_hourly_rate", type: "boolean", example: true),
                new OA\Property(property: "show_availability", type: "boolean", example: true),
                new OA\Property(property: "show_company_profile", type: "boolean", example: true),
            ],
            type: "object"
        ),
    ],
    type: "object"
)]
class UpdateUserPrivacySetting
{
}
