<?php

namespace App\OpenApi\Schemas\User;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: "UserExperienceSchema",
    type: "object",
    properties: [
        new OA\Property(
            property: "id",
            type: "integer",
            example: 1
        ),
        new OA\Property(
            property: "province",
            type: "object",
            properties: [
                new OA\Property(
                    property: "id",
                    type: "integer",
                    nullable: true,
                    example: 10
                ),
                new OA\Property(
                    property: "name",
                    type: "string",
                    nullable: true,
                    example: "Tehran"
                ),
            ]
        ),
        new OA\Property(
            property: "country",
            type: "object",
            properties: [
                new OA\Property(
                    property: "id",
                    type: "integer",
                    nullable: true,
                    example: 1
                ),
                new OA\Property(
                    property: "name",
                    type: "string",
                    nullable: true,
                    example: "Iran"
                ),
            ]
        ),
        new OA\Property(
            property: "company_name",
            type: "string",
            example: "Example Company"
        ),
        new OA\Property(
            property: "position",
            type: "string",
            example: "Backend Developer"
        ),
        new OA\Property(
            property: "start_year",
            type: "string",
            format: "date-time",
            example: "2022-03-21T00:00:00.000000Z"
        ),
        new OA\Property(
            property: "end_year",
            type: "string",
            format: "date-time",
            nullable: true,
            example: "2024-03-20T00:00:00.000000Z"
        ),
         new OA\Property(
            property: "created_at",
            type: "string",
            format: "date-time",
            example: "2026-12-29T08:30:00.000000Z"
        ),
        new OA\Property(
            property: "updated_at",
            type: "string",
            format: "date-time",
            example: "2026-12-29T08:30:00.000000Z"
        ),
    ]
)]
class UserExperienceSchema
{
}