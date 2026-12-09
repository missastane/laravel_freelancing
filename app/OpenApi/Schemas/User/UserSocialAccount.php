<?php

namespace App\OpenApi\Schemas\User;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: "UserSocialAccount",
    properties: [
        new OA\Property(
            property: "provider",
            type: "string",
            enum: ["google", "github", "linkedin"],
            example: "google"
        ),
        new OA\Property(
            property: "provider_email",
            type: "string",
            nullable: true,
            format: "email",
            example: "user@gmail.com"
        ),
        new OA\Property(
            property: "provider_name",
            type: "string",
            nullable: true,
            example: "John Doe"
        ),
        new OA\Property(
            property: "avatar",
            type: "string",
            nullable: true,
            format: "uri",
            example: "https://example.com/avatar.jpg"
        ),
        new OA\Property(
            property: "created_at",
            type: "string",
            format: "date-time",
            nullable: true,
            example: "2026-12-08T10:30:00.000000Z"
        ),
    ],
    type: "object"
)]
class UserSocialAccount
{
}