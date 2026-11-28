<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\UpdateTrustedDeviceRequest;
use App\Http\Resources\User\TrustedDeviceResource;
use App\Http\Services\Auth\TrustedDeviceService;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class TrustedDeviceController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        private readonly TrustedDeviceService $trustedDeviceService
    ) {
    }

    #[OA\Get(
        path: "/api/auth/trusted-devices",
        summary: "Retrieve list of trusted devices",
        description: "Retrieve a paginated list of the authenticated user's active trusted devices. Only devices that have not been revoked and whose trust period has not expired are included.",
        tags: ["Authentication", "Trusted Devices"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/XLocale'),
            new OA\Parameter(
                name: 'page',
                in: 'query',
                required: false,
                description: 'Page number for pagination',
                schema: new OA\Schema(type: 'integer', minimum: 1, example: 1)
            ),
            new OA\Parameter(
                name: "per_page",
                in: "query",
                required: false,
                description: "Number of devices per page (default: 10)",
                schema: new OA\Schema(
                    type: "integer",
                    minimum: 1,
                    maximum: 50,
                    default: 10,
                    example: 15
                )
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "A paginated list of active trusted devices",
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(ref: "#/components/schemas/SuccessResponse"),
                        new OA\Schema(
                            properties: [
                                new OA\Property(
                                    property: "data",
                                    type: "array",
                                    items: new OA\Items(
                                        ref: "#/components/schemas/TrustedDevice"
                                    )
                                ),
                            ]
                        ),
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: "Unauthenticated. The access token is missing, invalid, or expired.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
            new OA\Response(
                response: 422,
                description: "Invalid pagination parameters.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
        ]
    )]
    public function index(Request $request)
    {
        $validated = $request->validate([
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ]);

        $devices = $this->trustedDeviceService->getActiveDevices(
            $request->user(),
            $validated['per_page'] ?? 10
        );

        return $this->success(
            $devices,
            __('messages.trusted_devices_retrieved'),
            200,
            TrustedDeviceResource::class
        );
    }

    #[OA\Get(
        path: "/api/auth/trusted-devices/show/{device}",
        summary: "Retrieve a trusted device",
        description: "Retrieve details of a specific active trusted device belonging to the authenticated user. Revoked or expired devices cannot be retrieved.",
        tags: ["Authentication", "Trusted Devices"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/XLocale'),
            new OA\Parameter(
                name: "device",
                in: "path",
                required: true,
                description: "ID of the trusted device",
                schema: new OA\Schema(
                    type: "integer",
                    minimum: 1,
                    example: 12
                )
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Trusted device retrieved successfully",
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(ref: "#/components/schemas/SuccessResponse"),
                        new OA\Schema(
                            properties: [
                                new OA\Property(
                                    property: "data",
                                    ref: "#/components/schemas/TrustedDevice"
                                ),
                            ]
                        ),
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: "Unauthenticated. The access token is missing, invalid, or expired.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
            new OA\Response(
                response: 404,
                description: "Trusted device not found or is no longer active.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
        ]
    )]
    public function show(Request $request, int $device)
    {
        $trustedDevice = $this->trustedDeviceService->findActiveDevice(
            $request->user(),
            $device
        );

        if (!$trustedDevice) {
            return $this->error(
                __('errors.trusted_device_not_found'),
                404
            );
        }

        return $this->success(
            $trustedDevice,
            __('messages.trusted_device_retrieved'),
            200,
            TrustedDeviceResource::class
        );
    }

    #[OA\Patch(
        path: "/api/auth/trusted-devices/update/{device}",
        summary: "Update trusted device name",
        description: "Update the custom name of an active trusted device belonging to the authenticated user. The device name can be set to null to remove the custom name.",
        tags: ["Authentication", "Trusted Devices"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/XLocale'),
            new OA\Parameter(
                name: "device",
                in: "path",
                required: true,
                description: "ID of the trusted device",
                schema: new OA\Schema(
                    type: "integer",
                    minimum: 1,
                    example: 12
                )
            ),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["device_name"],
                properties: [
                    new OA\Property(
                        property: "device_name",
                        type: "string",
                        nullable: true,
                        maxLength: 100,
                        example: "My Personal Laptop"
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "Trusted device name updated successfully",
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(ref: "#/components/schemas/SuccessResponse"),
                        new OA\Schema(
                            properties: [
                                new OA\Property(
                                    property: "data",
                                    ref: "#/components/schemas/TrustedDevice"
                                ),
                            ]
                        ),
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: "Unauthenticated. The access token is missing, invalid, or expired.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
            new OA\Response(
                response: 404,
                description: "Trusted device not found or is no longer active.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
            new OA\Response(
                response: 422,
                description: "Validation failed. The device name must be a string with a maximum length of 100 characters or null.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ValidationErrorResponse"
                )
            ),
        ]
    )]
    public function update(
        UpdateTrustedDeviceRequest $request,
        int $device
    ) {
        $trustedDevice = $this->trustedDeviceService->updateDeviceName(
            $request->user(),
            $device,
            $request->validated('device_name')
        );

        if (!$trustedDevice) {
            return $this->error(
                __('errors.trusted_device_not_found'),
                404
            );
        }

        return $this->success(
            $trustedDevice,
            __('messages.trusted_device_updated'),
            200,
            TrustedDeviceResource::class
        );
    }

    #[OA\Delete(
        path: "/api/auth/trusted-devices/delete/{device}",
        summary: "Revoke a trusted device",
        description: "Revoke trust for a specific active device belonging to the authenticated user. The trusted device record is retained, but its trusted status is revoked. This operation does not revoke the associated authentication session.",
        tags: ["Authentication", "Trusted Devices"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/XLocale'),
            new OA\Parameter(
                name: "device",
                in: "path",
                required: true,
                description: "ID of the trusted device to revoke",
                schema: new OA\Schema(
                    type: "integer",
                    minimum: 1,
                    example: 12
                )
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Trusted device revoked successfully",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/SuccessResponse"
                )
            ),
            new OA\Response(
                response: 401,
                description: "Unauthenticated. The access token is missing, invalid, or expired.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
            new OA\Response(
                response: 404,
                description: "Trusted device not found or is no longer active.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
        ]
    )]
    public function destroy(Request $request, int $device)
    {
        $revoked = $this->trustedDeviceService->revoke(
            $request->user(),
            $device
        );

        if (!$revoked) {
            return $this->error(
                __('errors.trusted_device_not_found'),
                404
            );
        }

        return $this->success(
            null,
            __('messages.trusted_device_revoked'),
            200
        );
    }

    #[OA\Delete(
        path: "/api/auth/trusted-devices/delete-all",
        summary: "Revoke all trusted devices",
        description: "Revoke trust for all active devices belonging to the authenticated user. Device records are retained, but their trusted status is revoked. This operation does not revoke authentication sessions.",
        tags: ["Authentication", "Trusted Devices"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/XLocale'),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "All active trusted devices revoked successfully",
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
                                            property: "revoked_count",
                                            type: "integer",
                                            example: 3,
                                            description: "Number of trusted devices revoked"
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
                description: "Unauthenticated. The access token is missing, invalid, or expired.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
        ]
    )]
    public function destroyAll(Request $request)
    {
        $revokedCount = $this->trustedDeviceService->revokeAllForUser(
            $request->user(),
            TrustedDeviceService::REASON_USER_REVOKED
        );

        return $this->success(
            [
                'revoked_count' => $revokedCount,
            ],
            __('messages.all_trusted_devices_revoked'),
            200
        );
    }
}
