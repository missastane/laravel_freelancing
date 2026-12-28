<?php

namespace App\OpenApi\Requests\Employer\Project;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'ProjectUpdateRequestSchema',
    title: 'Project Update Request Schema',
    description: 'Data required to update an existing Project.',
    type: 'object',
    required: [
        'title',
        'description',
        'project_category_id',
        'duration_time',
        'amount',
        'skills[]',
    ],
    properties: [
        new OA\Property(
            property: 'title',
            type: 'string',
            minLength: 2,
            maxLength: 255,
            pattern: '^[ا-یa-zA-Z0-9\-۰-۹ء-ي.,، ]+$',
            example: 'طراحی وب سایت'
        ),
        new OA\Property(
            property: 'description',
            type: 'string',
            minLength: 5,
            maxLength: 1000,
            pattern: '^[ا-یa-zA-Z0-9\-۰-۹ء-ي.,،?!؟ ]+$',
            example: 'طراحی سایت فروشگاهی با Laravel و React'
        ),
        new OA\Property(
            property: 'project_category_id',
            type: 'integer',
            example: 2
        ),
        new OA\Property(
            property: 'duration_time',
            type: 'integer',
            description: 'Estimated project duration in days.',
            example: 5
        ),
        new OA\Property(
            property: 'amount',
            type: 'number',
            description: 'Project budget in Tomans.',
            example: 700000
        ),
        new OA\Property(
            property: 'files[]',
            type: 'array',
            nullable: true,
            description: 'Optional project attachments. Maximum file size: 20480 KB per file.',
            items: new OA\Items(
                type: 'string',
                format: 'binary'
            )
        ),
        new OA\Property(
            property: 'skills[]',
            type: 'array',
            minItems: 1,
            description: 'Skill IDs to synchronize with the project.',
            items: new OA\Items(
                type: 'integer',
                example: 2
            )
        ),
        new OA\Property(
            property: '_method',
            type: 'string',
            description: 'HTTP method override.',
            example: 'PUT'
        ),
    ]
)]
class ProjectUpdateRequestSchema {}