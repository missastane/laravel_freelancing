<?php

namespace App\OpenApi\Schemas\Market;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'ConversationSchema',
    title: 'Conversation',
    description: 'Conversation information',
    type: 'object',
    properties: [
        new OA\Property(
            property: 'id',
            type: 'integer',
            example: 12
        ),
        new OA\Property(
            property: 'employer',
            type: 'object',
            properties: [
                new OA\Property(
                    property: 'id',
                    type: 'integer',
                    nullable: true,
                    example: 3
                ),
                new OA\Property(
                    property: 'first_name',
                    type: 'string',
                    nullable: true,
                    example: 'ایمان'
                ),
                new OA\Property(
                    property: 'last_name',
                    type: 'string',
                    nullable: true,
                    example: 'مدائنی'
                ),
                new OA\Property(
                    property: 'username',
                    type: 'string',
                    nullable: true,
                    example: 'iman_m'
                ),
            ]
        ),
        new OA\Property(
            property: 'freelancer',
            type: 'object',
            properties: [
                new OA\Property(
                    property: 'id',
                    type: 'integer',
                    nullable: true,
                    example: 5
                ),
                new OA\Property(
                    property: 'first_name',
                    type: 'string',
                    nullable: true,
                    example: 'علی'
                ),
                new OA\Property(
                    property: 'last_name',
                    type: 'string',
                    nullable: true,
                    example: 'محمدی'
                ),
                new OA\Property(
                    property: 'username',
                    type: 'string',
                    nullable: true,
                    example: 'ali_m'
                ),
            ]
        ),
        new OA\Property(
            property: 'status',
            type: 'string',
            example: 'Active'
        ),
        new OA\Property(
            property: 'messages',
            type: 'array',
            nullable: true,
            description: 'Conversation messages. Included only when the messages relationship has been loaded.',
            items: new OA\Items(
                ref: '#/components/schemas/MessageSchema'
            )
        ),
    ]
)]
class ConversationSchema
{
}