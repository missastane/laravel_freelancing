<?php

namespace App\OpenApi\Schemas\User;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: "AuthSession",
    type: "object",
    properties: [
        new OA\Property(
            property: "id",
            type: "integer",
            example: 70
        ),
        new OA\Property(
            property: "client_type",
            type: "string",
            enum: ["web", "mobile"],
            example: "web"
        ),
        new OA\Property(
            property: "user_agent",
            type: "string",
            nullable: true,
            example: "Mozilla/5.0 (Windows NT 10.0; Win64; x64)"
        ),
        new OA\Property(
            property: "ip_address",
            type: "string",
            nullable: true,
            example: "192.168.1.10"
        ),
        new OA\Property(
            property: "is_current",
            type: "boolean",
            example: true
        ),
        new OA\Property(
            property: "last_used_at",
            type: "string",
            format: "date-time",
            nullable: true,
            example: "2026-11-28T20:35:14+03:30"
        ),
        new OA\Property(
            property: "expires_at",
            type: "string",
            format: "date-time",
            example: "2026-12-28T20:35:14+03:30"
        ),
        new OA\Property(
            property: "created_at",
            type: "string",
            format: "date-time",
            example: "2026-11-28T10:00:00+03:30"
        ),
    ]
)]
class AuthSession
{
}
