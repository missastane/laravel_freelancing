<?php

namespace App\OpenApi\Schemas\Locale;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: "CountryOptionSchema",
    properties: [
        new OA\Property(property: "id", type: "integer", example: 1),
        new OA\Property(property: "name", type: "string", example: "Iran"),
        new OA\Property(property: "code", type: "string", example: "IR"),
        new OA\Property(property: "is_active", type: "boolean", example: true),
    ],
    type: "object"
)]
class CountryOptionSchema
{
}