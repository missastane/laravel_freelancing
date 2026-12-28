<?php

namespace App\OpenApi\Requests\Employer\Project;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'ProjectRequestSchema',
    title: 'Project Request Schema',
    description: 'Data required to create a new Project.',
    type: 'object',
    required: [
        'title',
        'description',
        'project_category_id',
        'duration_time',
        'amount',
        'skills',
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
            description: 'Must reference an existing project category.',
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
            description: 'Optional project attachments. Maximum file size: 20480 KB per file. Allowed formats: png, jpg, jpeg, gif, pdf, doc, docs and mp4.',
            items: new OA\Items(
                type: 'string',
                format: 'binary'
            )
        ),
        new OA\Property(
            property: 'skills',
            type: 'array',
            minItems: 1,
            description: 'At least one existing skill ID is required.',
            items: new OA\Items(
                type: 'integer',
                example: 2
            )
        ),
    ]
)]
class ProjectRequestSchema
{
}