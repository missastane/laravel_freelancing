<?php

namespace App\OpenApi\Schemas\Market;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'MessageSchema',
    title: 'Message',
    description: 'Conversation message information',
    type: 'object',
    properties: [
        new OA\Property(
            property: 'id',
            type: 'integer',
            example: 12
        ),
        new OA\Property(
            property: 'sender',
            type: 'string',
            description: 'Username of the message sender',
            example: 'ali_m'
        ),
        new OA\Property(
            property: 'message',
            type: 'string',
            example: 'سلام، فایل‌های مورد نیاز پروژه رو ارسال کردم.'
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
            example: '2025-02-22T10:30:00Z'
        ),
        new OA\Property(
            property: 'parent',
            ref: '#/components/schemas/MessageParentSchema',
            nullable: true
        ),
    ]
)]
class MessageSchema
{
}