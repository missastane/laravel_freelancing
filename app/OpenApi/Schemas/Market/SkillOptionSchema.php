<?php

namespace App\OpenApi\Schemas\Market;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'SkillOptionSchema',
    title: 'Skill Option Schema',
    description: 'Skill Option information',
    type: 'object',
    properties: [
        new OA\Property(
            property: 'id',
            type: 'integer',
            example: 1
        ),
        new OA\Property(
            property: 'original_title',
            type: 'string',
            example: 'Programming'
        ),
           new OA\Property(
            property: 'persian_title',
            type: 'string',
            example: 'برنامه نویسی'
        ),
    ]
)]
class SkillOptionSchema
{
}