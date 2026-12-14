<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\ActivityLogRequest;
use App\Http\Services\User\ActivityLogService;
use App\Http\Resources\User\ActivityLogResource;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

class ActivityLogController extends Controller
{
    use ApiResponseTrait;
    public function __construct(
        private ActivityLogService $activityLogService
    ) {
    }

    #[OA\Get(
        path: "/api/profile/activity-logs",
        summary: "Get User Activity Logs",
        description: "Returns the authenticated user's activity logs with optional filters and pagination.",
        tags: ["Customer-Profile", "ActivityLog"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(ref: "#/components/parameters/XLocale"),

            new OA\Parameter(
                name: "category",
                in: "query",
                required: false,
                description: "Filter activity logs by category.",
                schema: new OA\Schema(
                    type: "string",
                    enum: [
                        "security",
                        "profile",
                        "projects",
                        "proposals",
                        "contracts",
                        "payments",
                        "messages",
                        "system",
                    ]
                )
            ),

            new OA\Parameter(
                name: "severity",
                in: "query",
                required: false,
                description: "Filter activity logs by severity.",
                schema: new OA\Schema(
                    type: "string",
                    enum: ["info", "warning", "critical"]
                )
            ),

            new OA\Parameter(
                name: "event_key",
                in: "query",
                required: false,
                description: "Filter activity logs by event key.",
                schema: new OA\Schema(
                    type: "string",
                    maxLength: 120
                )
            ),

            new OA\Parameter(
                name: "per_page",
                in: "query",
                required: false,
                description: "Number of activity logs per page. Default is 15, maximum is 100.",
                schema: new OA\Schema(
                    type: "integer",
                    default: 15,
                    minimum: 1,
                    maximum: 100
                )
            ),

            new OA\Parameter(
                name: "page",
                in: "query",
                required: false,
                description: "The page number.",
                schema: new OA\Schema(
                    type: "integer",
                    default: 1,
                    minimum: 1
                )
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Successfully fetched activity logs",
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(
                            ref: "#/components/schemas/SuccessResponse"
                        ),
                        new OA\Schema(
                            properties: [
                                new OA\Property(
                                    property: "data",
                                    type: "array",
                                    items: new OA\Items(
                                        ref: "#/components/schemas/ActivityLog"
                                    )
                                )
                            ]
                        ),
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: "Unauthenticated",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
            new OA\Response(
                response: 422,
                description: "Validation Error",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
        ]
    )]
    public function index(ActivityLogRequest $request): JsonResponse
    {
        $logs = $this->activityLogService->getUserActivityLogs(
            user: $request->user(),
            filters: $request->only([
                'category',
                'severity',
                'event_key',
                'per_page',
            ])
        );

        return $this->success(
            $logs,
            __('messages.success_fetched'),
            200,
            ActivityLogResource::class
        );
    }
}