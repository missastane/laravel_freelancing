<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\UpdateUserNotificationCategorySettingRequest;
use App\Http\Resources\User\UserNotificationCategorySettingResource;
use App\Http\Services\User\UserNotificationCategorySettingService;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class UserNotificationCategorySettingController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        protected UserNotificationCategorySettingService $notificationCategorySettingService
    ) {
    }


    #[OA\Get(
        path: "/api/profile/notification-category-settings",
        summary: "Retrieve notification category settings",
        description: "Retrieve the authenticated user's notification category settings for their currently active role. Default settings are automatically created for categories that do not yet have a stored preference. The security category is always enabled and cannot be disabled.",
        tags: ["Profile", "Notification Settings"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "X-Locale",
                in: "header",
                required: false,
                schema: new OA\Schema(
                    type: "string",
                    enum: ["en", "fa"],
                    default: "en"
                )
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Notification category settings retrieved successfully.",
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(ref: "#/components/schemas/SuccessResponse"),
                        new OA\Schema(
                            properties: [
                                new OA\Property(
                                    property: "data",
                                    ref: "#/components/schemas/UserNotificationCategorySetting"
                                ),
                            ]
                        ),
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: "Unauthenticated, or the current authentication session is invalid, expired, or revoked.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
        ]
    )]
    public function show(Request $request): JsonResponse
    {
        $settings = $this->notificationCategorySettingService
            ->getSettings($request->user());

        return $this->success(
            (new UserNotificationCategorySettingResource($settings)),
            __('messages.user_notification_category_settings_retrieved')
        );
    }


    #[OA\Patch(
        path: "/api/profile/notification-category-settings",
        summary: "Update notification category settings",
        description: "Update one or more notification category preferences for the authenticated user's currently active role. Only categories available for the active role can be updated. The security category is always enabled and cannot be modified. Omitted categories remain unchanged.",
        tags: ["Profile", "Notification Settings"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "X-Locale",
                in: "header",
                required: false,
                schema: new OA\Schema(
                    type: "string",
                    enum: ["en", "fa"],
                    default: "en"
                )
            ),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["categories"],
                properties: [
                    new OA\Property(
                        property: "categories",
                        type: "array",
                        minItems: 1,
                        items: new OA\Items(
                            type: "object",
                            required: ["category", "enabled"],
                            properties: [
                                new OA\Property(
                                    property: "category",
                                    type: "string",
                                    example: "messages",
                                    description: "The notification category. Allowed values depend on the user's active role."
                                ),
                                new OA\Property(
                                    property: "enabled",
                                    type: "boolean",
                                    example: false
                                ),
                            ]
                        ),
                        example: [
                            [
                                "category" => "messages",
                                "enabled" => false,
                            ],
                            [
                                "category" => "contracts",
                                "enabled" => true,
                            ],
                        ]
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "Notification category settings updated successfully.",
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(ref: "#/components/schemas/SuccessResponse"),
                        new OA\Schema(
                            properties: [
                                new OA\Property(
                                    property: "data",
                                    ref: "#/components/schemas/UserNotificationCategorySetting"
                                ),
                            ]
                        ),
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: "Unauthenticated, or the current authentication session is invalid, expired, or revoked.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
            new OA\Response(
                response: 422,
                description: "Validation error. The request contains invalid, duplicate, or unavailable notification categories.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ValidationErrorResponse"
                )
            ),
        ]
    )]
    public function update(
        UpdateUserNotificationCategorySettingRequest $request
    ): JsonResponse {
        $settings = $this->notificationCategorySettingService->updateSettings(
            $request->user(),
            $request->validated()
        );

        return $this->success(
            new UserNotificationCategorySettingResource($settings),
            __('messages.user_notification_category_settings_updated')
        );
    }
}
