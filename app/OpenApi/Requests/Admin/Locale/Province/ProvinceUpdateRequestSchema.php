<?php

namespace App\OpenApi\Requests\Admin\Locale\Province;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'ProvinceUpdateRequestSchema',
    type: 'object',
    required: ['name'],
    properties: [
        new OA\Property(
            property: 'name',
            type: 'string',
            pattern: '^[\x{0600}-\x{06FF}\s]+$',
            description: 'Only Persian letters and spaces are allowed.',
            example: 'بوشهر'
        ),
    ]
)]
class ProvinceUpdateRequestSchema
{
}