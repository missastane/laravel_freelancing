<?php

namespace App\OpenApi\Schemas\Market;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'ProjectStatsSchema',
    title: 'Project Stats Schema',
    description: 'Statistics related to project duration and budget.',
    type: 'object',
    properties: [
        new OA\Property(
            property: 'min_days',
            type: 'integer',
            example: 5
        ),
        new OA\Property(
            property: 'max_days',
            type: 'integer',
            example: 30
        ),
        new OA\Property(
            property: 'min_price',
            type: 'number',
            format: 'float',
            example: 2000000
        ),
        new OA\Property(
            property: 'max_price',
            type: 'number',
            format: 'float',
            example: 12000000
        ),
    ]
)]
class ProjectStatsSchema {}