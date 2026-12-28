<?php

namespace App\OpenApi\Schemas\Market;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'ProposalMilestoneSchema',
    title: 'Proposal Milestone Schema',
    description: 'A milestone included in a freelancer proposal.',
    type: 'object',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'title', type: 'string', example: 'طراحی رابط کاربری'),
        new OA\Property(property: 'description', type: 'string', example: 'طراحی صفحات اصلی وب‌سایت'),
        new OA\Property(property: 'amount', type: 'number', format: 'float', example: 2000000),
        new OA\Property(property: 'duration_time', type: 'integer', example: 5),
        new OA\Property(
            property: 'due_date',
            type: 'string',
            format: 'date-time',
            nullable: true,
            example: '2027-01-05T12:00:00.000000Z'
        ),
    ]
)]
class ProposalMilestoneSchema {}
