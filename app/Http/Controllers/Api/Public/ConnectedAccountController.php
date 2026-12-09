<?php

namespace App\Http\Controllers\Api\Public;
use OpenApi\Attributes as OA;
use App\Http\Controllers\Controller;
use App\Http\Services\User\SocialAccountService;
use App\Http\Resources\User\UserSocialAccountResource;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ConnectedAccountController extends Controller
{
    use ApiResponseTrait;
    public function __construct(
        private readonly SocialAccountService $socialAccountService
    ) {
    }

    #[OA\Get(
        path: "/api/auth/connected-accounts",
        summary: "Get Connected Social Accounts",
        description: "Retrieve all social accounts connected to the authenticated user's account. Each supported provider can only be connected once per user. The response includes provider information, account email, account name, avatar, and connection date.",
        tags: ["Authentication"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(ref: "#/components/parameters/XLocale"),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Connected social accounts retrieved successfully.",
                content: new OA\JsonContent(
                      allOf: [
                        new OA\Schema(ref: "#/components/schemas/SuccessResponse"),
                        new OA\Schema(
                            properties: [
                                new OA\Property(
                                    property: "data",
                                    type: "array",
                                    items: new OA\Items(
                                        ref: "#/components/schemas/UserSocialAccount"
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
            )
        ]
    )]
    public function index(Request $request): JsonResponse
    {
        $accounts = $this->socialAccountService->getUserSocialAccounts(
            $request->user()
        );

        return $this->success(
            UserSocialAccountResource::collection($accounts),
            __('messages.connected_accounts_retrieved')
        );
    }

    #[OA\Delete(
        path: "/api/auth/connected-accounts/{provider}",
        summary: "Disconnect Social Account",
        description: "Disconnect a social account from the authenticated user's account. Only the connection belonging to the authenticated user and specified provider is removed.",
        tags: ["Authentication"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(ref: "#/components/parameters/XLocale"),
            new OA\Parameter(
                name: "provider",
                description: "Social authentication provider.",
                in: "path",
                required: true,
                schema: new OA\Schema(
                    type: "string",
                    enum: ["google", "github", "linkedin"],
                    example: "google"
                )
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Connected social account disconnected successfully.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/SuccessResponse"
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
                description: "No connected account was found for the specified provider.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            )
        ]
    )]
    public function disconnect(string $provider): JsonResponse
    {
        $disconnected = $this->socialAccountService->disconnect(
            request()->user(),
            $provider
        );

        if (!$disconnected) {
            return $this->error(
                __('errors.connected_account_not_found'),
                404
            );
        }

        return $this->success(
            null,
            __('messages.connected_account_disconnected')
        );
    }
}