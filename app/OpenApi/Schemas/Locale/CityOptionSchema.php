<?php

namespace App\OpenApi\Schemas\Locale;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'CityOptionSchema',
    type: 'object',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'name', type: 'string', example: 'رشت'),
        new OA\Property(property: 'province_id', type: 'integer', example: 3),
       
    ]
)]
class CityOptionSchema
{
}
