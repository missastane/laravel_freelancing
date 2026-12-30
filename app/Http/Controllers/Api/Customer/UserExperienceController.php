<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Freelancer\WorkExperienceRequest;
use App\Http\Requests\SearchRequest;
use App\Http\Resources\User\WorkExperienceResource;
use App\Http\Services\User\WorkExperienceService;
use App\Models\Market\WorkExperience;
use App\Traits\ApiResponseTrait;
use Exception;
use OpenApi\Attributes as OA;

class UserExperienceController extends Controller
{
    use ApiResponseTrait;

    public function __construct(protected WorkExperienceService $workExperienceService)
    {
    }

    #[OA\Get(
        path: "/api/user-experience",
        summary: "Get Freelancer Work Experiences",
        description: "Retrieve a paginated list of work experiences belonging to the authenticated freelancer.",
        tags: ["Customer-Experience"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(ref: "#/components/parameters/XLocale"),
            new OA\Parameter(
                name: 'page',
                in: 'query',
                required: false,
                description: 'Page number',
                schema: new OA\Schema(
                    type: 'integer',
                    minimum: 1,
                    example: 1
                )
            ),
            new OA\Parameter(
                name: 'per_page',
                in: 'query',
                required: false,
                description: 'Number of records per page',
                schema: new OA\Schema(
                    type: 'integer',
                    minimum: 1,
                    example: 15
                )
            ),
            new OA\Parameter(
                name: 'sort_by',
                in: 'query',
                required: false,
                description: 'Column used to sort work experiences',
                schema: new OA\Schema(
                    type: 'string',
                    enum: ['id', 'created_at', 'updated_at'],
                    example: "created_at"
                )
            ),
            new OA\Parameter(
                name: 'sort_dir',
                in: 'query',
                required: false,
                description: 'Sorting direction',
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
                description: "Freelancer work experiences retrieved successfully.",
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
                                                ref: "#/components/schemas/UserExperienceSchema"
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
        $works = $this->workExperienceService->getUserExperiences($request->validated());
        return $this->success($works, resource: WorkExperienceResource::class);
    }

    #[OA\Post(
        path: "/api/user-experience/store",
        summary: "Create Freelancer Work Experience",
        description: "Create a new work experience record for the authenticated freelancer.",
        tags: ["Customer-Experience"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(ref: "#/components/parameters/XLocale"),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                ref: "#/components/schemas/StoreUserExperienceRequestSchema"
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: "Freelancer work experience created successfully.",
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(ref: "#/components/schemas/SuccessResponse"),
                        new OA\Schema(
                            properties: [
                                new OA\Property(
                                    property: "data",
                                    ref: "#/components/schemas/UserExperienceSchema"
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
            new OA\Response(
                response: 403,
                description: "Unauthorized action.",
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
    public function store(WorkExperienceRequest $request)
    {
        try {
            $inputs = $request->validated();
            $newExperience = $this->workExperienceService->storeExperience($inputs);
            return $this->success(
                $newExperience,
                __('messages.work_experience_created'),
                201,
                WorkExperienceResource::class
            );
        } catch (Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    #[OA\Get(
        path: "/api/user-experience/show/{workExperience}",
        summary: "Get Freelancer Work Experience Details",
        description: "Retrieve details of a specific work experience record.",
        tags: ["Customer-Experience", "Customer-Experience/Form"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(ref: "#/components/parameters/XLocale"),
            new OA\Parameter(
                name: "workExperience",
                in: "path",
                required: true,
                description: "ID of the work experience record.",
                schema: new OA\Schema(
                    type: "integer",
                    format: "int64",
                    example: 1
                )
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Work experience retrieved successfully.",
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(ref: "#/components/schemas/SuccessResponse"),
                        new OA\Schema(
                            properties: [
                                new OA\Property(
                                    property: "data",
                                    ref: "#/components/schemas/UserExperienceSchema"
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
            new OA\Response(
                response: 404,
                description: "Work experience not found.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
        ]
    )]
    public function show(WorkExperience $workExperience)
    {
        return $this->success($this->workExperienceService->showExperience($workExperience), resource: WorkExperienceResource::class);
    }

    #[OA\Patch(
        path: "/api/user-experience/update/{workExperience}",
        summary: "Update Freelancer Work Experience",
        description: "Partially update an existing work experience record. Only the fields that need to be updated should be provided. Provided fields cannot be null or empty.",
        tags: ["Customer-Experience"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(ref: "#/components/parameters/XLocale"),
            new OA\Parameter(
                name: "workExperience",
                in: "path",
                required: true,
                description: "ID of the work experience record.",
                schema: new OA\Schema(
                    type: "integer",
                    format: "int64",
                    example: 1
                )
            ),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                ref: "#/components/schemas/UpdateUserExperienceRequestSchema"
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "Freelancer work experience updated successfully.",
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(ref: "#/components/schemas/SuccessResponse"),
                        new OA\Schema(
                            properties: [
                                new OA\Property(
                                    property: "data",
                                    ref: "#/components/schemas/UserExperienceSchema"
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
            new OA\Response(
                response: 403,
                description: "Unauthorized action.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
            new OA\Response(
                response: 404,
                description: "Work experience not found.",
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
    public function update(WorkExperience $workExperience, WorkExperienceRequest $request)
    {
        try {
            $inputs = $request->validated();
            $updated = $this->workExperienceService->updateExperience($workExperience, $inputs);
            return $this->success(
                $updated,
                __('messages.work_experience_updated'),
                resource: WorkExperienceResource::class
            );
        } catch (Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    #[OA\Delete(
        path: "/api/user-experience/delete/{workExperience}",
        summary: "Delete Freelancer Work Experience",
        description: "Delete an existing work experience record.",
        tags: ["Customer-Experience"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(ref: "#/components/parameters/XLocale"),
            new OA\Parameter(
                name: "workExperience",
                in: "path",
                required: true,
                description: "ID of the work experience record to delete.",
                schema: new OA\Schema(
                    type: "integer",
                    format: "int64",
                    example: 1
                )
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Freelancer work experience deleted successfully.",
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(ref: "#/components/schemas/SuccessResponse"),
                        new OA\Schema(
                            properties: [
                                new OA\Property(
                                    property: "data",
                                    type: "object",
                                    nullable: true,
                                    example: null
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
            new OA\Response(
                response: 403,
                description: "Unauthorized action.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
            new OA\Response(
                response: 404,
                description: "Work experience not found.",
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
    public function delete(WorkExperience $workExperience)
    {
        try {
            $this->workExperienceService->deleteExperience($workExperience);
            return $this->success(null, __('messages.work_experience_deleted'));
        } catch (Exception $e) {
            return $this->error($e->getMessage());
        }
    }
}
