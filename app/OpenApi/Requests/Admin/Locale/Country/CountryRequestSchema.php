<?php

namespace App\OpenApi\Requests\Admin\Locale\Country;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: "CountryRequestSchema",
    required: ["name"],
    properties: [
        new OA\Property(
            property: "name",
            type: "string",
            minLength: 2,
            maxLength: 100,
            example: "Iran"
        ),
        new OA\Property(
            property: "code",
            type: "string",
            nullable: true,
            minLength: 2,
            maxLength: 2,
            example: "IR"
        ),
    ],
    type: "object"
)]
class CountryRequestSchema
{
}