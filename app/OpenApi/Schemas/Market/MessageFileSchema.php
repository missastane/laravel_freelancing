<?php

namespace App\OpenApi\Schemas\Market;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'MessageFileSchema',
    title: 'Message File',
    description: 'Message attachment information',
    type: 'object',
    properties: [
        new OA\Property(
            property: 'id',
            type: 'integer',
            example: 5
        ),
        new OA\Property(
            property: 'name',
            type: 'string',
            example: 'document.pdf'
        ),
        new OA\Property(
            property: 'path',
            type: 'string',
            example: '2356489'
        ),
        new OA\Property(
            property: 'size',
            type: 'integer',
            example: 102400
        ),
        new OA\Property(
            property: 'download_url',
            type: 'string',
            format: 'uri',
            example: 'https://example.com/api/files/5/download'
        ),
    ]
)]
class MessageFileSchema
{
}