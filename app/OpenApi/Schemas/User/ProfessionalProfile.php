<?php

namespace App\OpenApi\Schemas\User;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: "ProfessionalProfile",
    title: "Professional Profile info",
    description: "User Professional Profile schema",
    type: "object",
    properties: [
        new OA\Property(property: "id", type: "integer", example: 1),
        new OA\Property(property: "username", type: "string", example: "ایمان"),
        new OA\Property(property: "first_name", type: "string", example: "ایمان", nullable: true),
        new OA\Property(property: "last_name", type: "string", example: "مدائنی", nullable: true),
        new OA\Property(property: "avatar_photo", type: "string", format: "uri", example: "/path/image.jpg", nullable: true),
        new OA\Property(property: "active_role", type: "string", example: "کارفرما"),
        new OA\Property(property: "about_me", type: "string", example: "رشته اصلی من ریاضی است", nullable: true),
        new OA\Property(
            property: "location",
            description: "User's profile location. Each location component is nullable if it has not been selected.",
            type: "object",
            properties: [
                new OA\Property(
                    property: "country",
                    ref: "#/components/schemas/CountryOptionSchema",
                    nullable: true
                ),
                new OA\Property(
                    property: "province",
                    ref: "#/components/schemas/ProvinceOptionSchema",
                    nullable: true
                ),
                new OA\Property(
                    property: "city",
                    ref: "#/components/schemas/CityOptionSchema",
                    nullable: true
                ),
            ]
        ),
        new OA\Property(property: "created_at", description: "creation datetime", type: "string", format: "date-time", example: "2025-02-22T10:00:00Z"),
    ]
)]
class ProfessionalProfile
{
}
