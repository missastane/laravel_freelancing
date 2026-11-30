<?php

namespace App\OpenApi\Schemas\User;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: "UserNotificationCategorySetting",
    type: "object",
    properties: [
        new OA\Property(
            property: "role",
            type: "string",
            enum: ["employer", "freelancer", "admin"],
            example: "freelancer"
        ),
        new OA\Property(
            property: "categories",
            type: "array",
            items: new OA\Items(
                type: "object",
                required: ["category", "enabled"],
                properties: [
                    new OA\Property(
                        property: "category",
                        type: "string",
                        example: "messages"
                    ),
                    new OA\Property(
                        property: "enabled",
                        type: "boolean",
                        example: true
                    ),
                    new OA\Property(
                        property: "locked",
                        type: "boolean",
                        nullable: true,
                        example: true,
                        description: "Indicates whether the category is locked and cannot be disabled. Only present for the security category."
                    ),
                ]
            )
        ),
    ]
)]


class UserNotificationCategorySetting
{
}
