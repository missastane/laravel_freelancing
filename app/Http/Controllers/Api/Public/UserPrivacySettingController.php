<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\UpdateUserPrivacySettingRequest;
use App\Http\Resources\User\UserPrivacySettingResource;
use App\Http\Services\User\UserPrivacySettingService;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class UserPrivacySettingController extends Controller
{
    use ApiResponseTrait;
    public function __construct(
        protected UserPrivacySettingService $privacySettingService
    ) {
    }

    #[OA\Get(
        path: "/api/profile/privacy-settings",
        summary: "Retrieve user privacy settings",
        description: "Retrieve the authenticated user's privacy settings, including shared privacy preferences and role-specific profile visibility settings. If no settings records exist, default settings will be created and returned based on the user's active role.",
        tags: ["Profile", "Privacy Settings"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/XLocale'),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Privacy settings retrieved successfully",
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(ref: "#/components/schemas/SuccessResponse"),
                        new OA\Schema(
                            properties: [
                                new OA\Property(
                                    property: "data",
                                    ref: "#/components/schemas/UserPrivacySetting"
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
        $settings = $this->privacySettingService->getSettings(
            $request->user()
        );

        return $this->success(
            new UserPrivacySettingResource($settings),
            __('messages.privacy_settings_retrieved')
        );
    }

    #[OA\Patch(
        path: "/api/profile/privacy-settings",
        summary: "Update user privacy settings",
        description: "Update the authenticated user's shared privacy preferences and role-specific settings based on the user's active role. Only the provided settings will be updated. Role-specific fields that do not apply to the active role will be ignored.",
        tags: ["Profile", "Privacy Settings"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/XLocale'),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                ref: "#/components/schemas/UpdateUserPrivacySetting"
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "Privacy settings updated successfully",
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(ref: "#/components/schemas/SuccessResponse"),
                        new OA\Schema(
                            properties: [
                                new OA\Property(
                                    property: "data",
                                    ref: "#/components/schemas/UserPrivacySetting"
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
                description: "Validation error. The provided privacy settings contain invalid values or fields.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ValidationErrorResponse"
                )
            ),
        ]
    )]
    public function update(UpdateUserPrivacySettingRequest $request)
    {
        $settings = $this->privacySettingService->updateSettings(
            $request->user(),
            $request->validated()
        );

        return $this->success(
            new UserPrivacySettingResource($settings),
            __('messages.privacy_settings_updated')
        );
    }
}
