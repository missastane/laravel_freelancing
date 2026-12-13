<?php

namespace App\Http\Controllers\Api\Public;
use App\Http\Requests\Auth\OAuthRedirectRequest;
use App\Http\Services\Auth\OAuthService;
use Illuminate\Http\RedirectResponse;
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
        private readonly SocialAccountService $socialAccountService,
        private readonly OAuthService $oauthService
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

    #[OA\Get(
        path: "/api/auth/connected-accounts/{provider}/redirect",
        summary: "Connect OAuth Provider Account",
        description: "Generate an OAuth authorization URL to connect an external provider account (Google, GitHub, or LinkedIn OpenID Connect) to the currently authenticated user. This endpoint requires authentication. Both web and mobile clients must provide a valid PKCE code challenge. The authenticated user's ID is securely stored in the OAuth state and is never accepted from client input. This flow only connects an account and does not perform login or registration.",
        security: [
            ["bearerAuth" => []]
        ],
        tags: ["Connected Accounts"],
        parameters: [
            new OA\Parameter(
                ref: "#/components/parameters/XLocale"
            ),
            new OA\Parameter(
                name: "provider",
                in: "path",
                required: true,
                description: "OAuth provider to connect.",
                schema: new OA\Schema(
                    type: "string",
                    enum: ["google", "github", "linkedin-openid"]
                ),
                example: "github"
            ),
            new OA\Parameter(
                name: "client_type",
                in: "query",
                required: true,
                description: "Client type initiating the connection flow.",
                schema: new OA\Schema(
                    type: "string",
                    enum: ["web", "mobile"]
                ),
                example: "web"
            ),
            new OA\Parameter(
                name: "code_challenge",
                in: "query",
                required: true,
                description: "A Base64URL-encoded SHA-256 PKCE code challenge required for both web and mobile clients. Must consist of exactly 43 characters.",
                schema: new OA\Schema(
                    type: "string",
                    minLength: 43,
                    maxLength: 43,
                    pattern: "^[A-Za-z0-9_-]{43}$"
                ),
                example: "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNO"
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "OAuth connection authorization URL generated successfully.",
                headers: [
                    new OA\Header(
                        header: "Set-Cookie",
                        description: "Web clients receive an HttpOnly OAuth state cookie scoped to the connected-account callback path. The cookie expires after 5 minutes. Mobile clients do not receive this cookie.",
                        schema: new OA\Schema(
                            type: "string"
                        )
                    ),
                ],
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(
                            ref: "#/components/schemas/SuccessResponse"
                        ),
                        new OA\Schema(
                            properties: [
                                new OA\Property(
                                    property: "data",
                                    type: "object",
                                    properties: [
                                        new OA\Property(
                                            property: "url",
                                            type: "string",
                                            format: "uri",
                                            description: "OAuth authorization URL of the selected provider. The client must redirect the user to this URL.",
                                            example: "https://github.com/login/oauth/authorize?..."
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
                description: "Unauthenticated. A valid access token is required.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
            new OA\Response(
                response: 422,
                description: "Validation Error. Missing or invalid client type or PKCE code challenge.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ValidationErrorResponse"
                )
            ),
        ]
    )]
    public function connectRedirect(
        OAuthRedirectRequest $request,
        string $provider
    ): JsonResponse {
        abort_unless(
            in_array($provider, ['google', 'github', 'linkedin-openid'], true),
            404
        );

        $data = $request->validated();

        $result = $this->oauthService->connectRedirect(
            provider: $provider,
            clientType: $data['client_type'],
            codeChallenge: $data['code_challenge'],
            user: $request->user()
        );

        $response = $this->success([
            'url' => $result['url'],
        ]);

        if ($data['client_type'] === 'web') {
            $response = $response->withCookie(cookie(
                $result['cookie_name'],
                $result['state'],
                5,
                "/api/auth/connected-accounts/{$provider}/callback",
                null,
                (bool) config('session.secure'),
                true,
                false,
                'lax'
            ));
        }

        return $response;
    }

    #[OA\Get(
        path: "/api/auth/connected-accounts/{provider}/callback",
        summary: "Handle Connected Account OAuth Callback",
        description: "Handle the authorization response returned by the selected OAuth provider (Google, GitHub, or LinkedIn OpenID Connect) during the connected-account flow. The OAuth state is validated against the state stored on the backend. Web clients must also provide the dynamically named HttpOnly state cookie created during the connect redirect step. The provider identity is connected to the authenticated user's account identified by the validated OAuth state. This endpoint does not authenticate the user, issue authentication tokens, or create a registration token. Both web and mobile clients are redirected with the connection result. Successful connections return connection=success. Failed connections return connection=error and a reason containing the error code. Web clients are redirected to the frontend Connected Accounts settings page, while mobile clients are redirected to the configured application deep link.",
        tags: ["Authentication"],
        parameters: [
            new OA\Parameter(
                ref: "#/components/parameters/XLocale"
            ),
            new OA\Parameter(
                name: "provider",
                in: "path",
                required: true,
                description: "OAuth provider.",
                schema: new OA\Schema(
                    type: "string",
                    enum: ["google", "github", "linkedin-openid"]
                ),
                example: "google"
            ),
            new OA\Parameter(
                name: "state",
                in: "query",
                required: false,
                description: "OAuth state returned by the selected provider. Must match the state generated during the connect redirect step. Required for a valid callback.",
                schema: new OA\Schema(
                    type: "string"
                ),
                example: "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNO"
            ),
            new OA\Parameter(
                name: "code",
                in: "query",
                required: false,
                description: "Authorization code returned by the selected provider. Used to retrieve the provider's user identity. The provider may return an error instead.",
                schema: new OA\Schema(
                    type: "string"
                ),
                example: "4/0Ab..."
            ),
            new OA\Parameter(
                name: "error",
                in: "query",
                required: false,
                description: "OAuth error returned by the provider when the user denies authorization or the authorization request fails.",
                schema: new OA\Schema(
                    type: "string"
                ),
                example: "access_denied"
            ),
        ],
        responses: [
            new OA\Response(
                response: 302,
                description: "The callback is processed and the client is redirected with the connection result. No authentication tokens or registration tokens are issued.",
                headers: [
                    new OA\Header(
                        header: "Location",
                        description: "Web: frontend Connected Accounts settings URL. Mobile: configured application deep link. Both contain flow=connect and connection=success or connection=error. Failed connections also include the reason query parameter.",
                        schema: new OA\Schema(
                            type: "string",
                            example: "http://localhost:5173/settings/connections?flow=connect&connection=success"
                        )
                    ),
                    new OA\Header(
                        header: "Set-Cookie",
                        description: "For web clients, the temporary OAuth state cookie is expired when its name can be determined and the validated client type is web. No authentication cookies are issued.",
                        schema: new OA\Schema(
                            type: "string"
                        )
                    ),
                ]
            ),
            new OA\Response(
                response: 404,
                description: "The requested OAuth provider is not supported.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
        ]
    )]
    public function connectCallback(
        Request $request,
        string $provider
    ): RedirectResponse {
        abort_unless(
            in_array($provider, ['google', 'github', 'linkedin-openid'], true),
            404
        );

        $state = $request->query('state');

        $cookieName = is_string($state) && $state !== ''
            ? $this->oauthService->cookieName($provider, $state)
            : null;

        $result = $this->oauthService->connectCallback(
            provider: $provider,
            returnedState: is_string($state) ? $state : null,
            cookieState: $cookieName
            ? $request->cookie($cookieName)
            : null,
            providerError: $request->query('error')
        );

        $query = $result['status']
            ? [
                'flow' => 'connect',
                'connection' => 'success',
            ]
            : [
                'flow' => 'connect',
                'connection' => 'error',
                'reason' => $result['code'],
            ];

        if (($result['client_type'] ?? null) === 'mobile') {
            $redirectUrl = config('services.oauth.mobile_redirect_uri');
        } else {
            $redirectUrl = rtrim(config('services.frontend_url'), '/')
                . '/settings/connections';
        }

        $separator = str_contains($redirectUrl, '?') ? '&' : '?';

        $response = redirect()->away(
            $redirectUrl . $separator . http_build_query($query)
        );

        if (
            ($result['client_type'] ?? null) === 'web'
            && $cookieName
        ) {
            $response = $response->withCookie(cookie(
                $cookieName,
                '',
                -1,
                "/api/auth/connected-accounts/{$provider}/callback",
                null,
                (bool) config('session.secure'),
                true,
                false,
                'lax'
            ));
        }

        return $response;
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
                    enum: ["google", "github", "linkedin-openid"],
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