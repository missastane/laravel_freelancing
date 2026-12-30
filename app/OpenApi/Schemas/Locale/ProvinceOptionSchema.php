<?php

namespace App\OpenApi\Schemas\Locale;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'ProvinceOptionSchema',
    type: 'object',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'name', type: 'string', example: 'Tehran'),
        new OA\Property(property: 'country_id', type: 'integer', example: 1),
        new OA\Property(property: 'country_name', type: 'string', example: "Iran"),
    ]
)]
class ProvinceOptionSchema
{
}
