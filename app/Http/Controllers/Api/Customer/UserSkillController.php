<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Freelancer\SyncSkillRequest;
use App\Http\Resources\Market\SkillResource;
use App\Http\Services\User\UserSkillService;
use OpenApi\Attributes as OA;

class UserSkillController extends Controller
{
    public function __construct(
        protected UserSkillService $userSkillService
    ) {
    }

    #[OA\Get(
        path: "/api/user-skill",
        summary: "Get Freelancer Skills",
        description: "Retrieve all skills associated with the authenticated freelancer.",
        tags: ["Customer-Skill"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(ref: "#/components/parameters/XLocale"),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Freelancer skills retrieved successfully.",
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
                                                ref: "#/components/schemas/SkillSchema"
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
    public function index()
    {
        $userSkills = $this->userSkillService->getUserSkills();

        return $this->success(
            $userSkills,
            resource: SkillResource::class
        );
    }

    #[OA\Post(
        path: "/api/user-skill/sync",
        summary: "Sync Freelancer Skills",
        description: "Synchronize the skills associated with the authenticated freelancer. Existing skills not included in the submitted list will be detached.",
        tags: ["Customer-Skill"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(ref: "#/components/parameters/XLocale"),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["skills"],
                properties: [
                    new OA\Property(
                        property: "skills",
                        type: "array",
                        description: "List of skill IDs to associate with the freelancer. An empty array removes all existing skills.",
                        items: new OA\Items(
                            type: "integer",
                            example: 1
                        ),
                        example: [1, 2, 3]
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "Freelancer skills synchronized successfully.",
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
                                                ref: "#/components/schemas/SkillSchema"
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
            new OA\Response(
                response: 403,
                description: "The authenticated user does not have the freelancer role.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
            new OA\Response(
                response: 422,
                description: "Validation error. The skills field must be an array of valid, distinct skill IDs.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ValidationErrorResponse"
                )
            ),
        ]
    )]
    public function sync(SyncSkillRequest $request)
    {
        $inputs = $request->validated();

        $userSkills = $this->userSkillService->syncUserSkills(
            $inputs['skills']
        );

        return $this->success(
            $userSkills,
            __('messages.user_skill_synced'),
            resource: SkillResource::class
        );
    }
}