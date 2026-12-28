<?php

namespace App\OpenApi\Schemas\Market;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'ShortProjectSchema',
    title: 'Short Project',
    description: 'Basic project information',
    type: 'object',
    properties: [
        new OA\Property(
            property: 'id',
            type: 'integer',
            example: 1
        ),
        new OA\Property(
            property: 'title',
            type: 'string',
            example: 'برنامه نویسی لاراول'
        ),
        new OA\Property(
            property: 'slug',
            type: 'string',
            example: 'برنامه-نویسی-لاراول'
        ),
        new OA\Property(
            property: 'description',
            type: 'string',
            example: 'در این پروژه ما می خواهیم که یک پلتفرم را با فریم ورک لاراول پیاده سازی و اجرا کنیم.'
        ),
        new OA\Property(
            property: 'duration_time',
            type: 'integer',
            example: 15
        ),
        new OA\Property(
            property: 'amount',
            type: 'number',
            format: 'float',
            example: 7000000.000
        ),
        new OA\Property(
            property: 'status',
            type: 'object',
            properties: [
                new OA\Property(
                    property: 'value',
                    type: 'string',
                    enum: ['pending', 'in_progress', 'completed', 'cancelled'],
                    example: 'pending'
                ),
                new OA\Property(
                    property: 'label',
                    type: 'string',
                    example: 'Pending'
                ),
            ]
        ),
        new OA\Property(
            property: 'is_full_time',
            type: 'string',
            example: 'Full-time'
        ),
        new OA\Property(
            property: 'created_at',
            type: 'string',
            format: 'date-time',
            example: '2025-02-22T10:00:00Z'
        ),
        new OA\Property(
            property: 'updated_at',
            type: 'string',
            format: 'date-time',
            example: '2025-02-22T10:00:00Z'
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
            property: 'category',
            type: 'object',
            properties: [
                new OA\Property(
                    property: 'id',
                    type: 'integer',
                    example: 3
                ),
                new OA\Property(
                    property: 'name',
                    type: 'string',
                    example: 'برنامه نویسی'
                ),
            ]
        ),
        new OA\Property(
            property: 'files',
            type: 'array',
            items: new OA\Items(
                type: 'object',
                properties: [
                    new OA\Property(
                        property: 'id',
                        type: 'integer',
                        example: 3
                    ),
                    new OA\Property(
                        property: 'name',
                        type: 'string',
                        example: 'project-image.jpg'
                    ),
                    new OA\Property(
                        property: 'path',
                        type: 'string',
                        example: 'path://images/..'
                    ),
                    new OA\Property(
                        property: 'size',
                        type: 'integer',
                        example: 2356489
                    ),
                    new OA\Property(
                        property: 'mime_type',
                        type: 'string',
                        example: 'image/jpeg'
                    ),
                ]
            )
        ),
        new OA\Property(
            property: 'skills',
            type: 'array',
            items: new OA\Items(
                type: 'object',
                properties: [
                    new OA\Property(
                        property: 'id',
                        type: 'integer',
                        example: 3
                    ),
                    new OA\Property(
                        property: 'persian_title',
                        type: 'string',
                        example: 'ورد'
                    ),
                    new OA\Property(
                        property: 'original_title',
                        type: 'string',
                        example: 'word'
                    ),
                ]
            )
        ),
    ]
)]
class ShortProjectSchema
{
}