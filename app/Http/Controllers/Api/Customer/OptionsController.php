<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\FilterLocationRequest;
use App\Http\Resources\Locale\CityOptionResource;
use App\Http\Resources\Locale\CountryOptionResource;
use App\Http\Resources\Locale\ProvinceOptionResource;
use App\Http\Resources\Market\SkillResource;
use App\Http\Services\User\OptionsService;
use OpenApi\Attributes as OA;

class OptionsController extends Controller
{
    public function __construct(
        protected OptionsService $optionsService,

    ) {
    }

    #[OA\Get(
        path: "/api/profile/locations",
        summary: "Get location options",
        description: "Returns available countries, provinces, and cities for the authenticated user's profile location form. Only active countries are returned. Provinces can optionally be filtered by country_id, and cities can optionally be filtered by province_id. Both filters work independently. If both parameters are provided, province_id must belong to the specified country_id.",
        tags: ["Customer-Profile", "Options"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(ref: "#/components/parameters/XLocale"),
            new OA\Parameter(
                name: "country_id",
                in: "query",
                required: false,
                description: "Optional country ID used to filter provinces. If omitted, all provinces are returned. When provided, only provinces belonging to the specified country are returned.",
                schema: new OA\Schema(type: "integer", example: 1)
            ),
            new OA\Parameter(
                name: "province_id",
                in: "query",
                required: false,
                description: "Optional province ID used to filter cities. If omitted, all cities are returned. When provided, only cities belonging to the specified province are returned. If country_id is also provided, the specified province must belong to that country.",
                schema: new OA\Schema(type: "integer", example: 5)
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Location options retrieved successfully",
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(
                            ref: "#/components/schemas/SuccessResponse"
                        ),
                        new OA\Schema(
                            properties: [
                                new OA\Property(
                                    property: "data",
                                    type: "object",
                                    properties: [
                                        new OA\Property(
                                            property: "countries",
                                            type: "array",
                                            items: new OA\Items(
                                                ref: "#/components/schemas/CountryOptionSchema"
                                            )
                                        ),
                                        new OA\Property(
                                            property: "provinces",
                                            type: "array",
                                            items: new OA\Items(
                                                ref: "#/components/schemas/ProvinceOptionSchema"
                                            )
                                        ),
                                        new OA\Property(
                                            property: "cities",
                                            type: "array",
                                            items: new OA\Items(
                                                ref: "#/components/schemas/CityOptionSchema"
                                            )
                                        ),
                                    ]
                                )
                            ]
                        )
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: "Invalid, expired, revoked, reused, or missing refresh token. Also returned when both refresh token sources are provided.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
            new OA\Response(
                response: 422,
                description: "Validation error. Returned when country_id or province_id is invalid, or when province_id does not belong to the specified country_id.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ValidationErrorResponse"
                )
            ),
            new OA\Response(
                response: 500,
                description: "Internal server error",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
        ]
    )]
    public function getLocationOptions(FilterLocationRequest $request)
    {
        $data = $request->validated();
        $locationOptions = $this->optionsService->locationOptions($data);
        return $this->success(
            [
                'countries' => CountryOptionResource::collection($locationOptions['countries']),
                'provinces' => ProvinceOptionResource::collection($locationOptions['provinces']),
                'cities' => CityOptionResource::collection($locationOptions['cities'])
            ],
        );
    }

    #[OA\Get(
        path: "/api/options/skills",
        summary: "Get Customer Form Options",
        description: "Retrieve available skills information for customers forms.",
        tags: [
            "Customer-Skill",
            "Customer-Skill/Form",
            "Customer/Form",
            "Options"
        ],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(ref: "#/components/parameters/XLocale"),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Skill options retrieved successfully.",
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(ref: "#/components/schemas/SuccessResponse"),
                        new OA\Schema(
                            properties: [
                                new OA\Property(
                                    property: "data",
                                    type: "array",
                                    items: new OA\Items(
                                        ref: "#/components/schemas/SkillSchema"
                                    )
                                ),
                            ]
                        ),
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: "Unauthenticated - Invalid or expired access token.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
            new OA\Response(
                response: 403,
                description: "You are not authorized to perform this action.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
        ]
    )]
    public function skillOptions()
    {
        $skills = $this->optionsService->skillOptions();
        return $this->success($skills, resource: SkillResource::class);
    }

    #[OA\Get(
        path: "/api/options/provinces",
        summary: "Get Education Form Options",
        description: "Retrieve available provinces with their associated country information for customer forms.",
        tags: [
            "Customer-Education",
            "Customer-Education/Form",
            "Customer-Experience",
            "Customer-Experience/Form",
            "Options"
        ],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(ref: "#/components/parameters/XLocale"),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Province options retrieved successfully.",
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(ref: "#/components/schemas/SuccessResponse"),
                        new OA\Schema(
                            properties: [
                                new OA\Property(
                                    property: "data",
                                    type: "array",
                                    items: new OA\Items(
                                        ref: "#/components/schemas/ProvinceOptionSchema"
                                    )
                                ),
                            ]
                        ),
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: "Unauthenticated - Invalid or expired access token.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
            new OA\Response(
                response: 403,
                description: "You are not authorized to perform this action.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
        ]
    )]

    public function provincesOptions()
    {
        return $this->success($this->optionsService->provinceOptions(), resource: ProvinceOptionResource::class);
    }
}
