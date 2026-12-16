<?php

namespace App\OpenApi\Requests\Admin\Locale\Province;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'ProvinceStoreRequestSchema',
    type: 'object',
    required: ['name', 'country_id'],
    properties: [
        new OA\Property(
            property: 'name',
            type: 'string',
            pattern: '^[\x{0600}-\x{06FF}\s]+$',
            description: 'Only Persian letters and spaces are allowed.',
            example: 'بوشهر'
        ),
        new OA\Property(
            property: 'country_id',
            type: 'integer',
            description: 'ID of the country this province belongs to.',
            example: 1
        ),
    ]
)]
class ProvinceStoreRequestSchema
{
}