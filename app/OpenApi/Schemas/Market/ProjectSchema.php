<?php

namespace App\OpenApi\Schemas\Market;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'ProjectSchema',
    title: 'Project',
    description: 'Project information',
    allOf: [
        new OA\Schema(ref: '#/components/schemas/ShortProjectSchema'),
        new OA\Schema(
            type: 'object',
            properties: [
                new OA\Property(
                    property: 'is_favorite',
                    type: 'boolean',
                    nullable: true,
                    description: 'Indicates whether the project is in the authenticated freelancer\'s favorites. Null for users who are not freelancers or guests.',
                    example: true
                ),
                new OA\Property(
                    property: 'proposals_count',
                    type: 'integer',
                    nullable: true,
                    description: 'The total number of proposals submitted for this project. Only visible to authenticated users with the employer role. Returns null for other users.',
                    example: 7
                ),
            ]
        ),
    ]
)]
class ProjectSchema
{
}