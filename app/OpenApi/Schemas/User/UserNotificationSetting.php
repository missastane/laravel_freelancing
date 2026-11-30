<?php

namespace App\OpenApi\Schemas\User;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: "UserNotificationSetting",
    type: "object",
    properties: [
        new OA\Property(
            property: "channels",
            type: "object",
            properties: [
                new OA\Property(property: "in_app", type: "boolean", example: true),
                new OA\Property(property: "email", type: "boolean", example: true),
                new OA\Property(property: "push", type: "boolean", example: false),
            ]
        ),
        new OA\Property(
            property: "quiet_hours",
            type: "object",
            properties: [
                new OA\Property(property: "enabled", type: "boolean", example: false),
                new OA\Property(property: "start", type: "string", example: "22:00"),
                new OA\Property(property: "end", type: "string", example: "08:00"),
                new OA\Property(property: "timezone", type: "string", example: "UTC"),
            ]
        ),
        new OA\Property(
            property: "digest",
            type: "object",
            properties: [
                new OA\Property(property: "enabled", type: "boolean", example: false),
                new OA\Property(
                    property: "cadence",
                    type: "string",
                    enum: ["daily", "weekly"],
                    example: "daily"
                ),
            ]
        ),
    ]
)]
class UserNotificationSetting
{
}
