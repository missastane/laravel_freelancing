<?php

namespace App\OpenApi\Requests\Freelancer\WorkExperience;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: "StoreUserExperienceRequestSchema",
    type: "object",
    required: [
        "province_id",
        "company_name",
        "position",
        "start_year",
    ],
    properties: [
        new OA\Property(
            property: "province_id",
            type: "integer",
            example: 2,
            description: "An existing province ID."
        ),
        new OA\Property(
            property: "company_name",
            type: "string",
            minLength: 2,
            maxLength: 255,
            example: "شرکت فناوری اطلاعات"
        ),
        new OA\Property(
            property: "position",
            type: "string",
            minLength: 2,
            maxLength: 255,
            example: "برنامه‌نویس بک‌اند"
        ),
        new OA\Property(
            property: "start_year",
            type: "integer",
            example: 1754377390,
            description: "Start date as a Unix timestamp in seconds."
        ),
        new OA\Property(
            property: "end_year",
            type: "integer",
            nullable: true,
            example: 1754377390,
            description: "End date as a Unix timestamp in seconds."
        ),
    ]
)]
class StoreUserExperienceRequestSchema
{
}