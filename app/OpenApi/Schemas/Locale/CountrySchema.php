<?php

namespace App\OpenApi\Schemas\Locale;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: "CountrySchema",
    properties: [
        new OA\Property(property: "id", type: "integer", example: 1),
        new OA\Property(property: "name", type: "string", example: "Iran"),
        new OA\Property(property: "code", type: "string", example: "IR"),
        new OA\Property(property: "is_active", type: "boolean", example: true),
        new OA\Property(
            property: "created_at",
            type: "string",
            format: "date-time",
            example: "2026-12-15T08:30:00Z"
        ),
        new OA\Property(
            property: "updated_at",
            type: "string",
            format: "date-time",
            example: "2026-12-15T08:30:00Z"
        ),
    ],
    type: "object"
)]
class CountrySchema
{
}