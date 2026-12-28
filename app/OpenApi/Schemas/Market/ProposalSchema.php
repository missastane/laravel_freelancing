<?php

namespace App\OpenApi\Schemas\Market;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'ProposalSchema',
    title: 'Proposal Schema',
    description: 'A freelancer proposal submitted for a project.',
    type: 'object',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(
            property: 'freelancer',
            type: 'string',
            nullable: true,
            description: 'Username of the freelancer who submitted the proposal. Can be used to navigate to the freelancer public profile.',
            example: 'missastane'
        ),
        new OA\Property(property: 'project_id', type: 'integer', example: 12),
        new OA\Property(property: 'project_title', type: 'string', example: 'طراحی وب‌سایت فروشگاهی'),
        new OA\Property(property: 'project_price', type: 'number', format: 'float', example: 7000000),
        new OA\Property(property: 'project_days', type: 'integer', example: 15),
        new OA\Property(property: 'description', type: 'string', example: 'توضیحات پیشنهاد من برای انجام پروژه'),
        new OA\Property(
            property: 'total_amount',
            type: 'number',
            format: 'float',
            nullable: true,
            example: 6500000
        ),
        new OA\Property(
            property: 'due_date',
            type: 'string',
            format: 'date-time',
            nullable: true,
            example: '2027-01-10T12:00:00.000000Z'
        ),
        new OA\Property(
            property: 'status',
            type: 'object',
            description: 'Proposal status information.',
            properties: [
                new OA\Property(
                    property: 'value',
                    type: 'string',
                    description: 'Language-independent proposal status key.',
                    enum: ['pending', 'approved', 'rejected', 'withdrawn'],
                    example: 'pending'
                ),
                new OA\Property(
                    property: 'label',
                    type: 'string',
                    description: 'Localized proposal status label.',
                    example: 'Pending'
                ),
            ]
        ),
        new OA\Property(
            property: 'created_at',
            type: 'string',
            format: 'date-time',
            example: '2026-12-24T10:00:00.000000Z'
        ),
        new OA\Property(
            property: 'updated_at',
            type: 'string',
            format: 'date-time',
            example: '2026-12-24T10:00:00.000000Z'
        ),
        new OA\Property(
            property: 'milestones',
            type: 'array',
            items: new OA\Items(ref: '#/components/schemas/ProposalMilestoneSchema')
        ),
    ]
)]
class ProposalSchema
{
}