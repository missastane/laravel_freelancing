<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\UpdateUserNotificationSettingRequest;
use App\Http\Resources\User\UserNotificationSettingResource;
use App\Http\Services\User\UserNotificationSettingService;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class UserNotificationSettingController extends Controller
{
    use ApiResponseTrait;
    public function __construct(
        protected UserNotificationSettingService $notificationSettingService
    ) {
    }

    #[OA\Get(
        path: "/api/profile/notification-settings",
        summary: "Retrieve user notification settings",
        description: "Retrieve the authenticated user's notification settings, including delivery channels, quiet hours, and digest preferences. If no settings record exists, default settings will be created and returned.",
        tags: ["Profile", "Notification Settings"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/XLocale'),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Notification settings retrieved successfully",
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(ref: "#/components/schemas/SuccessResponse"),
                        new OA\Schema(
                            properties: [
                                new OA\Property(
                                    property: "data",
                                    ref: "#/components/schemas/UserNotificationSetting"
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
        $settings = $this->notificationSettingService->getSettings(
            $request->user()
        );

        return $this->success(
            $settings,
            __('messages.user_notification_settings_retrieved'),
            200,
            UserNotificationSettingResource::class
        );
    }


    #[OA\Patch(
        path: "/api/profile/notification-settings",
        summary: "Update user notification settings",
        description: "Update the authenticated user's notification settings. Partial updates are supported. Push notifications cannot currently be enabled because the delivery infrastructure is not yet available.",
        tags: ["Profile", "Notification Settings"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/XLocale'),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(
                        property: "in_app_enabled",
                        type: "boolean",
                        example: true
                    ),
                    new OA\Property(
                        property: "email_enabled",
                        type: "boolean",
                        example: true
                    ),
                    new OA\Property(
                        property: "sms_enabled",
                        type: "boolean",
                        example: false
                    ),
                    new OA\Property(
                        property: "quiet_hours_enabled",
                        type: "boolean",
                        example: true
                    ),
                    new OA\Property(
                        property: "quiet_hours_start",
                        type: "string",
                        format: "time",
                        example: "22:00"
                    ),
                    new OA\Property(
                        property: "quiet_hours_end",
                        type: "string",
                        format: "time",
                        example: "08:00"
                    ),
                    new OA\Property(
                        property: "timezone",
                        type: "string",
                        example: "Asia/Tehran"
                    ),
                    new OA\Property(
                        property: "digest_enabled",
                        type: "boolean",
                        example: true
                    ),
                    new OA\Property(
                        property: "digest_cadence",
                        type: "string",
                        enum: ["daily", "weekly"],
                        example: "daily"
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "Notification settings updated successfully",
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(ref: "#/components/schemas/SuccessResponse"),
                        new OA\Schema(
                            properties: [
                                new OA\Property(
                                    property: "data",
                                    ref: "#/components/schemas/UserNotificationSetting"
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
                description: "Validation error, including unsupported Push notification settings or invalid timezone, time, or digest cadence.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ValidationErrorResponse"
                )
            ),
        ]
    )]
    public function update(
        UpdateUserNotificationSettingRequest $request
    ): JsonResponse {
        $settings = $this->notificationSettingService->updateSettings(
            $request->user(),
            $request->validated()
        );

        return $this->success(
            $settings,
            __('messages.user_notification_settings_updated'),
            200,
            UserNotificationSettingResource::class
        );
    }
}
