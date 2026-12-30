<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Freelancer\UserEducationRequest;
use App\Http\Requests\SearchRequest;
use App\Http\Resources\Locale\ProvinceOptionResource;
use App\Http\Resources\User\UserEducationResource;
use App\Http\Services\User\UserEducationService;
use App\Models\Market\UserEducation;
use App\Traits\ApiResponseTrait;
use Exception;
use OpenApi\Attributes as OA;

class UserEducationController extends Controller
{
    use ApiResponseTrait;
    public function __construct(
        protected UserEducationService $userEducationService
    ) {
    }

    #[OA\Get(
        path: "/api/user-education",
        summary: "Get Freelancer Educations",
        description: "Retrieve a paginated list of educations belonging to the authenticated freelancer.",
        tags: ["Customer-Education"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(ref: "#/components/parameters/XLocale"),
            new OA\Parameter(
                name: 'page',
                in: 'query',
                required: false,
                description: 'Page number',
                schema: new OA\Schema(type: 'integer', example: 1)
            ),
            new OA\Parameter(
                name: 'per_page',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'integer', minimum: 1, example: 15)
            ),
            new OA\Parameter(
                name: 'sort_by',
                in: 'query',
                required: false,
                description: 'Sort projects by',
                schema: new OA\Schema(
                    type: 'string',
                    enum: ['id', 'created_at', 'updated_at'],
                    example: "id"
                )
            ),
            new OA\Parameter(
                name: 'sort_dir',
                in: 'query',
                required: false,
                description: 'Sort projects direction',
                schema: new OA\Schema(
                    type: 'string',
                    enum: ['asc', 'desc'],
                    example: "desc"
                )
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Freelancer educations retrieved successfully.",
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(ref: "#/components/schemas/SuccessResponse"),
                        new OA\Schema(
                            properties: [
                                new OA\Property(
                                    property: "data",
                                    type: "object",
                                    properties: [
                                        new OA\Property(
                                            property: "data",
                                            type: "array",
                                            items: new OA\Items(
                                                ref: "#/components/schemas/UserEducationSchema"
                                            )
                                        ),
                                    ]
                                ),
                            ]
                        ),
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
        ]
    )]
    public function index(SearchRequest $request)
    {
        $educations = $this->userEducationService->getUserEducations($request->validated());
        return $this->success($educations, resource: UserEducationResource::class);
    }

    #[OA\Get(
        path: "/api/user-education/options",
        summary: "Get Education Form Options",
        description: "Retrieve available provinces with their associated country information for freelancer education forms.",
        tags: [
            "Customer-Education",
            "Customer-Education/Form",
            "Customer-Experience",
            "Customer-Experience/Form"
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
    public function options()
    {
        return $this->success($this->userEducationService->options(), resource: ProvinceOptionResource::class);
    }

    #[OA\Post(
        path: "/api/user-education/store",
        summary: "Create Freelancer Education",
        description: "Create a new education record for the authenticated freelancer.",
        tags: ["Customer-Education"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(ref: "#/components/parameters/XLocale"),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: [
                    "province_id",
                    "university_name",
                    "field_of_study",
                    "degree",
                    "start_year",
                ],
                properties: [
                    new OA\Property(
                        property: "province_id",
                        type: "integer",
                        description: "Must reference an existing province.",
                        example: 2
                    ),
                    new OA\Property(
                        property: "university_name",
                        type: "string",
                        minLength: 2,
                        maxLength: 255,
                        description: "University name. Only Persian and English letters and numbers are accepted.",
                        example: "University of Tehran"
                    ),
                    new OA\Property(
                        property: "field_of_study",
                        type: "string",
                        minLength: 2,
                        maxLength: 255,
                        description: "Field of study. Only Persian and English letters and numbers are accepted.",
                        example: "Computer Engineering"
                    ),
                    new OA\Property(
                        property: "degree",
                        type: "string",
                        minLength: 2,
                        maxLength: 100,
                        description: "Education degree, such as High School, Associate, Bachelor's, Master's, Doctorate, or a custom degree title.",
                        example: "Bachelor's Degree"
                    ),
                    new OA\Property(
                        property: "start_year",
                        type: "integer",
                        format: "int64",
                        description: "Education start date as a Unix timestamp.",
                        example: 1754377390
                    ),
                    new OA\Property(
                        property: "end_year",
                        type: "integer",
                        format: "int64",
                        nullable: true,
                        description: "Education end date as a Unix timestamp. Null if the user is currently studying.",
                        example: 1754377390
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: "Freelancer education created successfully.",
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(ref: "#/components/schemas/SuccessResponse"),
                        new OA\Schema(
                            properties: [
                                new OA\Property(
                                    property: "data",
                                    ref: "#/components/schemas/UserEducationSchema"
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
            new OA\Response(
                response: 422,
                description: "Validation error.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ValidationErrorResponse"
                )
            ),
            new OA\Response(
                response: 500,
                description: "Internal server error.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
        ]
    )]
    public function store(UserEducationRequest $request)
    {
        try {
            $inputs = $request->validated();
            $newEducation = $this->userEducationService->storeEducation($inputs);
            return $this->success(
                $newEducation,
                __('messages.user_education_created'),
                201,
                UserEducationResource::class
            );
        } catch (Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    #[OA\Get(
        path: "/api/user-education/show/{userEducation}",
        summary: "Get details of a specific User Education",
        description: "Returns the details of a specific education record.",
        tags: ["Customer-Education", "Customer-Education/Form"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "userEducation",
                description: "ID of the User Education to fetch.",
                in: "path",
                required: true,
                schema: new OA\Schema(
                    type: "integer",
                    format: "int64"
                )
            ),
            new OA\Parameter(ref: "#/components/parameters/XLocale"),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Successfully fetched User Education details.",
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(ref: "#/components/schemas/SuccessResponse"),
                        new OA\Schema(
                            properties: [
                                new OA\Property(
                                    property: "data",
                                    ref: "#/components/schemas/UserEducationSchema"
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
                response: 404,
                description: "User Education not found.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
        ]
    )]
    public function show(UserEducation $userEducation)
    {
        return $this->success(
            $this->userEducationService->showEducation($userEducation),
            resource: UserEducationResource::class
        );
    }

    #[OA\Patch(
        path: "/api/user-education/update/{userEducation}",
        summary: "Partially Update an Existing User Education",
        description: "Allows the authenticated freelancer to partially update an existing education record. Only provided fields will be updated. Omitted fields retain their existing values. Required fields cannot be null when provided, while end_year can be null to indicate ongoing education.",
        tags: ["Customer-Education"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "userEducation",
                description: "ID of the User Education to update.",
                in: "path",
                required: true,
                schema: new OA\Schema(
                    type: "integer",
                    format: "int64"
                )
            ),
            new OA\Parameter(ref: "#/components/parameters/XLocale"),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(
                        property: "province_id",
                        type: "integer",
                        description: "Must reference an existing province. Cannot be null when provided.",
                        example: 2
                    ),
                    new OA\Property(
                        property: "university_name",
                        type: "string",
                        minLength: 2,
                        maxLength: 255,
                        description: "University name. Only Persian and English letters and numbers are accepted. Cannot be null when provided.",
                        example: "University of Tehran"
                    ),
                    new OA\Property(
                        property: "field_of_study",
                        type: "string",
                        minLength: 2,
                        maxLength: 255,
                        description: "Field of study. Only Persian and English letters and numbers are accepted. Cannot be null when provided.",
                        example: "Computer Engineering"
                    ),
                    new OA\Property(
                        property: "degree",
                        type: "string",
                        minLength: 2,
                        maxLength: 100,
                        description: "Education degree, such as high_school, associate, bachelor, master, doctorate, or a custom degree title. Cannot be null when provided.",
                        example: "bachelor"
                    ),
                    new OA\Property(
                        property: "start_year",
                        type: "integer",
                        format: "int64",
                        description: "Education start date as a Unix timestamp. Cannot be null when provided.",
                        example: 1754377390
                    ),
                    new OA\Property(
                        property: "end_year",
                        type: "integer",
                        format: "int64",
                        nullable: true,
                        description: "Education end date as a Unix timestamp. Can be null if the user is currently studying.",
                        example: 1754377390
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "Successfully updated User Education.",
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(ref: "#/components/schemas/SuccessResponse"),
                        new OA\Schema(
                            properties: [
                                new OA\Property(
                                    property: "data",
                                    ref: "#/components/schemas/UserEducationSchema"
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
            new OA\Response(
                response: 404,
                description: "User Education not found.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
            new OA\Response(
                response: 422,
                description: "Validation error.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ValidationErrorResponse"
                )
            ),
            new OA\Response(
                response: 500,
                description: "Internal server error.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
        ]
    )]
    public function update(UserEducation $userEducation, UserEducationRequest $request)
    {
        try {
            $inputs = $request->validated();

            $updated = $this->userEducationService->updateEducation(
                $userEducation,
                $inputs
            );

            return $this->success(
                $updated,
                __('messages.user_education_updated'),
                resource: UserEducationResource::class
            );
        } catch (Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    #[OA\Delete(
        path: "/api/user-education/delete/{userEducation}",
        summary: "Delete a User Education",
        description: "Allows the authenticated freelancer to delete an existing education record.",
        tags: ["Customer-Education"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "userEducation",
                description: "The ID of the User Education to be deleted.",
                in: "path",
                required: true,
                schema: new OA\Schema(
                    type: "integer",
                    format: "int64"
                )
            ),
            new OA\Parameter(ref: "#/components/parameters/XLocale"),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "User Education deleted successfully.",
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(ref: "#/components/schemas/SuccessResponse"),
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
            new OA\Response(
                response: 404,
                description: "User Education not found.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
            new OA\Response(
                response: 500,
                description: "Internal server error.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
        ]
    )]
    public function delete(UserEducation $userEducation)
    {
        try {
            $this->userEducationService->deleteEducation($userEducation);

            return $this->success(
                null,
                __('messages.user_education_deleted')
            );
        } catch (Exception $e) {
            return $this->error($e->getMessage());
        }
    }
}
