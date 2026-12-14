<?php

namespace App\OpenApi\Schemas\User;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: "ActivityLog",
    properties: [
        new OA\Property(property: "id", type: "integer", example: 125),
        new OA\Property(property: "event_key", type: "string", example: "auth.password_reset"),
        new OA\Property(property: "category", type: "string", example: "security"),
        new OA\Property(property: "severity", type: "string", example: "warning"),
        new OA\Property(property: "context_role", type: "string", nullable: true, example: "freelancer"),
        new OA\Property(
            property: "metadata",
            type: "object",
            nullable: true,
            example: []
        ),
        new OA\Property(property: "ip_address", type: "string", nullable: true, example: "192.168.1.10"),
        new OA\Property(property: "user_agent", type: "string", nullable: true, example: "Mozilla/5.0"),
        new OA\Property(property: "created_at", type: "string", format: "date-time", example: "2026-12-14T10:30:00Z"),
    ],
    type: "object"
)]
class ActivityLog
{
}