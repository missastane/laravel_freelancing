<?php

namespace App\OpenApi\Schemas\Market;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'MessageParentSchema',
    title: 'Message Parent',
    description: 'Parent message information',
    type: 'object',
    properties: [
        new OA\Property(
            property: 'id',
            type: 'integer',
            example: 10
        ),
        new OA\Property(
            property: 'sender',
            type: 'string',
            example: 'reza_dev'
        ),
        new OA\Property(
            property: 'message',
            type: 'string',
            example: 'لطفاً فایل طراحی رو بررسی کنید.'
        ),
        new OA\Property(
            property: 'files',
            type: 'array',
            items: new OA\Items(
                ref: '#/components/schemas/MessageFileSchema'
            )
        ),
        new OA\Property(
            property: 'sent_date',
            type: 'string',
            format: 'date-time',
            example: '2025-02-22T09:30:00Z'
        ),
    ]
)]
class MessageParentSchema
{
}