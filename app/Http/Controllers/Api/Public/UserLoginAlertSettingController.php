<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\UpdateUserLoginAlertSettingRequest;
use App\Http\Resources\User\UserLoginAlertSettingResource;
use App\Http\Services\User\UserLoginAlertSettingService;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class UserLoginAlertSettingController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        private UserLoginAlertSettingService $userSettingService
    ) {
    }

    #[OA\Get(
        path: "/api/profile/login-alert-settings",
        summary: "Retrieve user settings",
        description: "Retrieve the authenticated user's settings. If no settings record exists, default settings will be created and returned.",
        tags: ["Profile", "User Settings"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/XLocale'),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "User settings retrieved successfully",
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(ref: "#/components/schemas/SuccessResponse"),
                        new OA\Schema(
                            properties: [
                                new OA\Property(
                                    property: "data",
                                    ref: "#/components/schemas/UserLoginAlertSetting"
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
    public function show(Request $request)
    {
        $settings = $this->userSettingService->getSettings(
            $request->user()
        );

        return $this->success(
            $settings,
            __('messages.user_login_alert_settings_retrieved'),
            200,
            UserLoginAlertSettingResource::class
        );
    }


    #[OA\Patch(
        path: "/api/profile/login-alert-settings",
        summary: "Update user settings",
        description: "Update the authenticated user's settings. Both fields are optional, allowing individual settings to be updated independently.",
        tags: ["Profile", "User Settings"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/XLocale'),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(
                        property: "login_alerts_email",
                        type: "boolean",
                        example: false,
                        description: "Enable or disable email alerts for new device logins."
                    ),
                    new OA\Property(
                        property: "login_alerts_in_app",
                        type: "boolean",
                        example: true,
                        description: "Enable or disable in-app notifications for new device logins."
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "User settings updated successfully",
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(ref: "#/components/schemas/SuccessResponse"),
                        new OA\Schema(
                            properties: [
                                new OA\Property(
                                    property: "data",
                                    ref: "#/components/schemas/UserLoginAlertSetting"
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
                description: "Validation error",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ValidationErrorResponse"
                )
            ),
        ]
    )]
    public function update(UpdateUserLoginAlertSettingRequest $request)
    {
        $settings = $this->userSettingService->updateSettings(
            $request->user(),
            $request->validated()
        );

        return $this->success(
            $settings,
            __('messages.user_login_alert_settings_updated'),
            200,
            UserLoginAlertSettingResource::class
        );
    }
}