<?php

namespace App\OpenApi\Schemas\Market;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'ProjectCategoryOptionSchema',
    title: 'Project Category Option Schema',
    description: 'Project Category Option information',
    type: 'object',
    properties: [
        new OA\Property(
            property: 'id',
            type: 'integer',
            example: 1
        ),
        new OA\Property(
            property: 'name',
            type: 'string',
            example: 'برنامه نویسی'
        ),
    ]
)]
class ProjectCategoryOptionSchema
{
}