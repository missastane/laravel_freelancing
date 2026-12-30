<?php

namespace App\OpenApi\Schemas\User;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: "UserEducationSchema",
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
                    example: 8
                ),
                new OA\Property(
                    property: "name",
                    type: "string",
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
                    example: 1
                ),
                new OA\Property(
                    property: "name",
                    type: "string",
                    example: "Iran"
                ),
            ]
        ),
        new OA\Property(
            property: "university_name",
            type: "string",
            example: "University of Tehran"
        ),
        new OA\Property(
            property: "field_of_study",
            type: "string",
            example: "Computer Engineering"
        ),
         new OA\Property(
            property: "degree",
            type: "string",
            example: "Doctorate"
        ),
        new OA\Property(
            property: "start_year",
            type: "string",
            format: "date-time",
            example: "2018-09-23T00:00:00.000000Z"
        ),
        new OA\Property(
            property: "end_year",
            type: "string",
            format: "date-time",
            nullable: true,
            example: "2022-06-21T00:00:00.000000Z"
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
class UserEducationSchema
{
}