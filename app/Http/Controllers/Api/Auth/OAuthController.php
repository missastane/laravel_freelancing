<?php

namespace App\Http\Controllers\Api\Auth;
use OpenApi\Attributes as OA;
use App\Http\Controllers\Concerns\HandlesAuthResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\OAuthMobileExchangeRequest;
use App\Http\Requests\Auth\OAuthRedirectRequest;
use App\Http\Requests\Auth\OAuthRegistrationRequest;
use App\Http\Services\Auth\OAuthMobileHandoffService;
use App\Http\Services\Auth\OAuthService;
use App\Http\Services\User\UserService;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Throwable;

class OAuthController extends Controller
{
    use ApiResponseTrait;
    use HandlesAuthResponse;

    public function __construct(
        private OAuthService $oauthService,
        private UserService $userService,
        private OAuthMobileHandoffService $mobileHandoffService
    ) {
    }

    private function expireStateCookie(
        string $cookieName,
        string $provider
    ) {
        return cookie(
            $cookieName,
            '',
            -1,
            "/api/auth/oauth/{$provider}/callback",
            null,
            (bool) config('session.secure'),
            true,
            false,
            'lax'
        );
    }

    private function mobileHandoffRedirect(
        array $payload,
        string $codeChallenge
    ) {
        $code = $this->mobileHandoffService->create(
            $payload,
            $codeChallenge
        );

        $redirectUri = config('services.oauth.mobile_redirect_uri');

        $separator = str_contains($redirectUri, '?') ? '&' : '?';

        return redirect()->away(
            $redirectUri . $separator . http_build_query([
                'code' => $code,
            ])
        );
    }

    private function webHandoffRedirect(
        array $payload,
        string $codeChallenge
    ) {
        $code = $this->mobileHandoffService->create(
            $payload,
            $codeChallenge
        );

        $redirectUri = rtrim(
            config('services.frontend_url'),
            '/'
        ) . '/auth/oauth/callback';

        return redirect()->away(
            $redirectUri . '?' . http_build_query([
                'code' => $code,
            ])
        );
    }

    #[OA\Get(
        path: "/api/auth/oauth/{provider}/redirect",
        summary: "Redirect to OAuth Provider",
        description: "Generate an OAuth authorization URL for the selected provider (Google, GitHub, or LinkedIn OpenID Connect). Both web and mobile clients must provide a valid PKCE code challenge. Web clients receive an HttpOnly OAuth state cookie scoped to the selected provider's callback path.",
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
                name: "client_type",
                in: "query",
                required: true,
                description: "Client type initiating the OAuth flow.",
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
                description: "OAuth authorization URL generated successfully.",
                headers: [
                    new OA\Header(
                        header: "Set-Cookie",
                        description: "Web clients receive an HttpOnly OAuth state cookie. This cookie is scoped to the OAuth callback path and expires after 5 minutes. Mobile clients do not receive this cookie.",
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
                                            example: "https://www.linkedin.com/oauth/v2/authorization?..."
                                        ),
                                    ]
                                ),
                            ]
                        ),
                    ]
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
    public function redirect(
        OAuthRedirectRequest $request,
        string $provider
    ) {
        abort_unless(
            in_array($provider, ['google', 'github', 'linkedin-openid'], true),
            404
        );

        $data = $request->validated();

        $result = $this->oauthService->redirect(
            provider: $provider,
            clientType: $data['client_type'],
            codeChallenge: $data['code_challenge'] ?? null
        );

        $response = $this->success([
            'url' => $result['url'],
        ]);

        if ($data['client_type'] === 'web') {
            $response = $response->withCookie(cookie(
                $result['cookie_name'],
                $result['state'],
                5,
                "/api/auth/oauth/{$provider}/callback",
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
        path: "/api/auth/oauth/{provider}/callback",
        summary: "Handle OAuth Provider Callback",
        description: "Handle the authorization response returned by the selected OAuth provider (Google, GitHub, or LinkedIn OpenID Connect). The OAuth state is validated against the state stored on the backend. Web clients must also provide the dynamically named HttpOnly state cookie created during the redirect step. Both web and mobile clients receive a one-time handoff code instead of authentication tokens directly. Web clients are redirected to the frontend OAuth callback page, while mobile clients are redirected to the configured application deep link. The client must exchange the handoff code using the previously generated PKCE code verifier. Existing users are authenticated automatically or receive a two-factor challenge. New users receive a registration token and must select their account role before completing registration.",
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
                required: true,
                description: "OAuth state returned by the selected provider. Must match the state generated during the redirect step.",
                schema: new OA\Schema(
                    type: "string"
                ),
                example: "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNO"
            ),
            new OA\Parameter(
                name: "code",
                in: "query",
                required: false,
                description: "Authorization code returned by the selected provider. Required for a successful authorization callback. The provider may return an error instead.",
                schema: new OA\Schema(
                    type: "string"
                ),
                example: "4/0Ab..."
            ),
            new OA\Parameter(
                name: "error",
                in: "query",
                required: false,
                description: "OAuth error returned by the selected provider when the user denies authorization or the authorization request fails.",
                schema: new OA\Schema(
                    type: "string"
                ),
                example: "access_denied"
            ),
            new OA\Parameter(
                name: "trusted_device",
                in: "cookie",
                required: false,
                description: "Existing trusted-device credential. Used only by web clients during authentication.",
                schema: new OA\Schema(
                    type: "string"
                ),
                example: "trusted_device_token_value"
            ),
        ],
        responses: [
            new OA\Response(
                response: 302,
                description: "OAuth callback completed successfully. Both web and mobile clients receive a redirect containing a one-time handoff code. No authentication tokens are returned directly.",
                headers: [
                    new OA\Header(
                        header: "Location",
                        description: "Web: frontend OAuth callback URL containing the handoff code. Mobile: configured application deep link containing the handoff code.",
                        schema: new OA\Schema(
                            type: "string",
                            example: "http://localhost:5173/auth/oauth/callback?code=one_time_handoff_code"
                        )
                    ),
                    new OA\Header(
                        header: "Set-Cookie",
                        description: "For web clients, the OAuth state cookie is expired when present. Authentication cookies are not issued by this endpoint.",
                        schema: new OA\Schema(
                            type: "string"
                        )
                    ),
                ]
            ),
            new OA\Response(
                response: 400,
                description: "Invalid OAuth state or authorization denied by the user.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
            new OA\Response(
                response: 401,
                description: "OAuth provider authentication failed or authentication could not be completed.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
            new OA\Response(
                response: 422,
                description: "OAuth provider returned invalid or unverified user information.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ValidationErrorResponse"
                )
            ),
        ]
    )]
    public function callback(Request $request, string $provider)
    {
        abort_unless(
            in_array($provider, ['google', 'github', 'linkedin-openid'], true),
            404
        );

        $state = $request->query('state');

        $cookieName = is_string($state) && $state !== ''
            ? $this->oauthService->cookieName($provider, $state)
            : null;

        $result = $this->oauthService->callback(
            provider: $provider,
            returnedState: is_string($state) ? $state : null,
            cookieState: $cookieName
            ? $request->cookie($cookieName)
            : null,
            providerError: $request->query('error')
        );

        if (!$result['status']) {
            $response = $this->error(
                $result['message'],
                $result['code']
            );
        } else {
            $data = $result['data'];
            $clientType = $data['client_type'];

            // New user registration.
            if ($data['next_step'] === 'complete_registration') {
                $payload = [
                    'next_step' => 'complete_registration',
                    'registration_token' => $data['registration_token'],
                    'expires_in' => $data['expires_in'],
                ];

                if ($clientType === 'mobile') {
                    $response = $this->mobileHandoffRedirect(
                        $payload,
                        $data['code_challenge']
                    );
                } else {
                    $response = $this->webHandoffRedirect(
                        $payload,
                        $data['code_challenge']
                    );
                }
            } else {
                // Existing user: continue through the normal login flow.
                $authResult = $this->userService->authenticateUser(
                    $data['user'],
                    [
                        'client_type' => $clientType,
                        'remember_me' => true,
                        'ip_address' => $request->ip(),
                        'user_agent' => $request->userAgent(),
                        'trusted_device_token' => $clientType === 'web'
                            ? $request->cookie('trusted_device')
                            : null,

                        'auth_provider' => $provider,
                        'provider_email' => $data['provider_email'],
                    ]
                );

                if (!$authResult['status']) {
                    $response = $this->error(
                        $authResult['message'],
                        $authResult['code']
                    );
                } else {
                    $authData = $authResult['data'];

                    $payload = !empty($authData['requires_two_factor'])
                        ? [
                            'next_step' => 'two_factor',
                            'data' => $authData,
                        ]
                        : [
                            'next_step' => 'authenticated',
                            'data' => $authData,
                        ];

                    if ($clientType === 'mobile') {
                        $response = $this->mobileHandoffRedirect(
                            $payload,
                            $data['code_challenge']
                        );
                    } else {
                        $payload['message'] = $authResult['message'];
                        $payload['code'] = $authResult['code'];

                        $response = $this->webHandoffRedirect(
                            $payload,
                            $data['code_challenge']
                        );
                    }
                }
            }
        }

        // Expire the OAuth state cookie for both web and mobile flows.
        if ($cookieName) {
            $response = $response->withCookie(
                $this->expireStateCookie($cookieName, $provider)
            );
        }

        return $response;
    }

    #[OA\Post(
        path: "/api/auth/oauth/register",
        summary: "Complete Google OAuth Registration",
        description: "Complete registration for a new user who authenticated through Google OAuth. The registration token is obtained from the Google OAuth callback and is valid for 10 minutes and single use. The user must select an account role: employer (1) or freelancer (2). After successful registration, an authentication session is created automatically. The remember-me option is disabled for newly registered users. If two-factor authentication is enabled, a temporary login challenge is returned instead of issuing authentication tokens.",
        tags: ["Authentication"],
        parameters: [
            new OA\Parameter(
                ref: "#/components/parameters/XLocale"
            ),
            new OA\Parameter(
                name: "trusted_device",
                in: "cookie",
                required: false,
                description: "Existing trusted-device credential. Used only by web clients. Mobile clients must provide this credential through the request body.",
                schema: new OA\Schema(
                    type: "string"
                ),
                example: "trusted_device_token_value"
            ),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: [
                    "registration_token",
                    "role",
                    "client_type"
                ],
                properties: [
                    new OA\Property(
                        property: "registration_token",
                        type: "string",
                        description: "Temporary single-use registration token returned by the Google OAuth callback. Expires after 10 minutes.",
                        example: "random_registration_token"
                    ),
                    new OA\Property(
                        property: "role",
                        type: "integer",
                        enum: [1, 2],
                        description: "Selected account role. 1 = employer, 2 = freelancer.",
                        example: 2
                    ),
                    new OA\Property(
                        property: "client_type",
                        type: "string",
                        enum: ["web", "mobile"],
                        description: "Client type completing the registration.",
                        example: "web"
                    ),
                    new OA\Property(
                        property: "trusted_device_token",
                        type: "string",
                        nullable: true,
                        description: "Trusted-device credential. Used only by mobile clients. Web clients send this credential through the HttpOnly trusted_device cookie.",
                        example: "trusted_device_token_value"
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "Registration and authentication completed successfully, or two-factor authentication is required.",
                headers: [
                    new OA\Header(
                        header: "Set-Cookie",
                        description: "For successful web authentication, refresh_token (HttpOnly) and XSRF-TOKEN cookies are issued. Mobile clients receive tokens in JSON. No authentication cookies or tokens are issued when a two-factor challenge is required.",
                        schema: new OA\Schema(
                            type: "string"
                        )
                    ),
                ],
                content: new OA\JsonContent(
                    oneOf: [
                        // Successful registration and authentication.
                        new OA\Schema(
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
                                                    property: "access_token",
                                                    type: "string",
                                                    description: "JWT access token.",
                                                    example: "eyJ0eXAiOiJK..."
                                                ),
                                                new OA\Property(
                                                    property: "token_type",
                                                    type: "string",
                                                    example: "bearer"
                                                ),
                                                new OA\Property(
                                                    property: "expires_in",
                                                    type: "integer",
                                                    description: "Access token lifetime in seconds.",
                                                    example: 3600
                                                ),
                                                new OA\Property(
                                                    property: "refresh_token",
                                                    type: "string",
                                                    description: "Returned only to mobile clients. Web clients receive the refresh token through an HttpOnly cookie.",
                                                    example: "random_refresh_token_value"
                                                ),
                                            ]
                                        )
                                    ]
                                )
                            ]
                        ),

                        // Two-factor authentication required.
                        new OA\Schema(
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
                                                    property: "requires_two_factor",
                                                    type: "boolean",
                                                    example: true
                                                ),
                                                new OA\Property(
                                                    property: "challenge_token",
                                                    type: "string",
                                                    description: "Temporary token required to complete two-factor authentication.",
                                                    example: "a1b2c3d4..."
                                                ),
                                                new OA\Property(
                                                    property: "expires_in",
                                                    type: "integer",
                                                    description: "Challenge lifetime in seconds.",
                                                    example: 300
                                                ),
                                            ]
                                        )
                                    ]
                                )
                            ]
                        ),
                    ]
                )
            ),

            new OA\Response(
                response: 403,
                description: "Authentication failed because the user's email address has not been verified.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),

            new OA\Response(
                response: 422,
                description: "Validation error. Possible causes include an invalid or expired registration token, invalid role, duplicate email address, or an already connected social account.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ValidationErrorResponse"
                )
            ),
        ]
    )]
    public function register(OAuthRegistrationRequest $request)
    {
        try {
            $data = $request->validated();

            // Create the OAuth user account.
            $user = $this->userService->registerOAuthUser(
                $data['registration_token'],
                (int) $data['role']
            );

            // Authenticate the newly registered user.
            $authResult = $this->userService->authenticateUser($user, [
                'client_type' => $data['client_type'],
                'remember_me' => false,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'trusted_device_token' => $data['client_type'] === 'mobile'
                    ? ($data['trusted_device_token'] ?? null)
                    : $request->cookie('trusted_device'),
            ]);

            if (!$authResult['status']) {
                return $this->error(
                    $authResult['message'],
                    $authResult['code']
                );
            }

            $responseData = $authResult['data'];

            // Handle two-factor authentication if required.
            if (!empty($responseData['requires_two_factor'])) {
                return $this->success(
                    $responseData,
                    $authResult['message'],
                    $authResult['code']
                );
            }

            return $this->authenticatedResponse(
                $responseData,
                $authResult['message'],
                $authResult['code'],
                $data['client_type'],
                false
            );

        } catch (ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    #[OA\Post(
        path: "/api/auth/oauth/web/exchange",
        summary: "Exchange OAuth Web Handoff Code",
        description: "Exchange a one-time OAuth handoff code for the authentication or registration result. The web application receives this code through the frontend callback URL after completing Google OAuth. It must submit the original PKCE code verifier used to generate the code challenge. The handoff code is single-use, expires after 120 seconds, and can only be consumed with the matching code verifier. For fully authenticated users, the access token is returned in the JSON response while the refresh token is delivered through an HttpOnly cookie. An XSRF-TOKEN cookie is also issued. New users receive registration information and must complete registration by selecting an account role.",
        tags: ["Authentication"],
        parameters: [
            new OA\Parameter(
                ref: "#/components/parameters/XLocale"
            ),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["code", "code_verifier"],
                properties: [
                    new OA\Property(
                        property: "code",
                        type: "string",
                        minLength: 43,
                        maxLength: 43,
                        pattern: "^[A-Za-z0-9_-]{43}$",
                        description: "One-time handoff code received through the frontend callback URL.",
                        example: "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNO"
                    ),
                    new OA\Property(
                        property: "code_verifier",
                        type: "string",
                        minLength: 43,
                        maxLength: 128,
                        pattern: "^[A-Za-z0-9._~-]{43,128}$",
                        description: "Original PKCE code verifier used to generate the SHA-256 code challenge during the OAuth redirect request.",
                        example: "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789-._~"
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "Handoff code successfully exchanged. The response depends on the OAuth flow result. Authentication responses include refresh_token and XSRF-TOKEN cookies.",
                headers: [
                    new OA\Header(
                        header: "Set-Cookie",
                        description: "Contains the refresh_token HttpOnly cookie and the XSRF-TOKEN cookie. Both have a 30-day lifetime for this web exchange.",
                        schema: new OA\Schema(
                            type: "string",
                            example: "refresh_token=encrypted_value; HttpOnly; Path=/; Max-Age=2592000; SameSite=Lax"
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
                                    description: "OAuth result. Its structure depends on the next step.",
                                    properties: [
                                        new OA\Property(
                                            property: "next_step",
                                            type: "string",
                                            enum: [
                                                "authenticated",
                                                "complete_registration"
                                            ],
                                            description: "Next action required by the frontend. Present for registration responses. The authenticated response contains authentication data directly.",
                                            example: "complete_registration"
                                        ),
                                        new OA\Property(
                                            property: "data",
                                            type: "object",
                                            nullable: true,
                                            description: "Authentication or two-factor challenge data. For authenticated responses, the access token is returned here and the refresh token is delivered through an HttpOnly cookie.",
                                            properties: [
                                                new OA\Property(
                                                    property: "access_token",
                                                    type: "string",
                                                    description: "JWT access token returned after successful authentication.",
                                                    example: "eyJ0eXAiOiJK..."
                                                ),
                                                new OA\Property(
                                                    property: "token_type",
                                                    type: "string",
                                                    example: "bearer"
                                                ),
                                                new OA\Property(
                                                    property: "expires_in",
                                                    type: "integer",
                                                    description: "Access token or challenge lifetime in seconds.",
                                                    example: 3600
                                                ),
                                                new OA\Property(
                                                    property: "requires_two_factor",
                                                    type: "boolean",
                                                    example: true
                                                ),
                                                new OA\Property(
                                                    property: "challenge_token",
                                                    type: "string",
                                                    description: "Temporary token required to complete two-factor authentication.",
                                                    example: "a1b2c3d4..."
                                                ),
                                            ]
                                        ),
                                        new OA\Property(
                                            property: "registration_token",
                                            type: "string",
                                            description: "Temporary registration token. Present when next_step is complete_registration.",
                                            example: "random_registration_token"
                                        ),
                                        new OA\Property(
                                            property: "expires_in",
                                            type: "integer",
                                            description: "Registration token lifetime in seconds.",
                                            example: 600
                                        ),
                                    ]
                                )
                            ]
                        ),
                    ]
                )
            ),

            new OA\Response(
                response: 400,
                description: "Invalid, expired, already consumed handoff code, or code verifier does not match the original code challenge.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),

            new OA\Response(
                response: 422,
                description: "Validation error. The handoff code or code verifier is missing or has an invalid format.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ValidationErrorResponse"
                )
            ),
        ]
    )]
    public function webExchange(OAuthMobileExchangeRequest $request)
    {
        $data = $request->validated();

        $result = $this->mobileHandoffService->consume(
            code: $data['code'],
            codeVerifier: $data['code_verifier']
        );

        if (!$result) {
            return $this->error(
                __('errors.oauth_invalid_handoff'),
                400
            );
        }

        $nextStep = $result['next_step'] ?? null;

        // Registration must be completed before authentication.
        if ($nextStep === 'complete_registration') {
            return $this->success(
                $result,
                __('messages.oauth_exchange_successful'),
                200
            );
        }

        // Two-factor authentication challenge.
        if ($nextStep === 'two_factor') {
            return $this->success(
                $result['data'],
                $result['message'] ?? __('messages.two_factor_required'),
                $result['code'] ?? 200
            );
        }

        // Fully authenticated user.
        if ($nextStep === 'authenticated') {
            $authData = $result['data'];

            return $this->authenticatedResponse(
                $authData,
                $result['message'],
                $result['code'],
                'web',
                true
            );
        }

        return $this->error(
            __('errors.oauth_invalid_handoff'),
            400
        );
    }

    #[OA\Post(
        path: "/api/auth/oauth/mobile/exchange",
        summary: "Exchange OAuth Mobile Handoff Code",
        description: "Exchange a one-time OAuth handoff code for the authentication or registration result. The mobile application receives this code through the configured application deep link after completing Google OAuth. It must submit the original PKCE code verifier used to generate the code challenge. The handoff code is single-use, expires after 120 seconds, and can only be consumed with the matching code verifier. Authentication tokens are returned only when the OAuth flow resulted in successful authentication. New users receive registration information and must complete registration by selecting an account role.",
        tags: ["Authentication"],
        parameters: [
            new OA\Parameter(
                ref: "#/components/parameters/XLocale"
            ),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["code", "code_verifier"],
                properties: [
                    new OA\Property(
                        property: "code",
                        type: "string",
                        minLength: 43,
                        maxLength: 43,
                        pattern: "^[A-Za-z0-9_-]{43}$",
                        description: "One-time handoff code received through the application deep link.",
                        example: "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNO"
                    ),
                    new OA\Property(
                        property: "code_verifier",
                        type: "string",
                        minLength: 43,
                        maxLength: 128,
                        pattern: "^[A-Za-z0-9._~-]{43,128}$",
                        description: "Original PKCE code verifier used to generate the SHA-256 code challenge during the OAuth redirect request.",
                        example: "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789-._~"
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "Handoff code successfully exchanged. The returned data depends on the OAuth flow result.",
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
                                    description: "OAuth result returned by the handoff service. Contains either authentication data, a two-factor challenge, or registration information.",
                                    properties: [
                                        new OA\Property(
                                            property: "next_step",
                                            type: "string",
                                            enum: [
                                                "authenticated",
                                                "two_factor",
                                                "complete_registration"
                                            ],
                                            description: "Next action the mobile application must perform.",
                                            example: "authenticated"
                                        ),
                                        new OA\Property(
                                            property: "data",
                                            type: "object",
                                            nullable: true,
                                            description: "Authentication tokens or two-factor challenge information. Present for authenticated and two_factor results.",
                                            properties: [
                                                new OA\Property(
                                                    property: "access_token",
                                                    type: "string",
                                                    description: "JWT access token. Present when authentication is completed.",
                                                    example: "eyJ0eXAiOiJK..."
                                                ),
                                                new OA\Property(
                                                    property: "refresh_token",
                                                    type: "string",
                                                    description: "Refresh token returned to the mobile application after successful authentication.",
                                                    example: "random_refresh_token_value"
                                                ),
                                                new OA\Property(
                                                    property: "token_type",
                                                    type: "string",
                                                    example: "bearer"
                                                ),
                                                new OA\Property(
                                                    property: "expires_in",
                                                    type: "integer",
                                                    description: "Access token or challenge lifetime in seconds.",
                                                    example: 3600
                                                ),
                                                new OA\Property(
                                                    property: "requires_two_factor",
                                                    type: "boolean",
                                                    example: true
                                                ),
                                                new OA\Property(
                                                    property: "challenge_token",
                                                    type: "string",
                                                    description: "Temporary token required to complete two-factor authentication.",
                                                    example: "a1b2c3d4..."
                                                ),
                                            ]
                                        ),
                                        new OA\Property(
                                            property: "registration_token",
                                            type: "string",
                                            description: "Temporary registration token. Present when next_step is complete_registration.",
                                            example: "random_registration_token"
                                        ),
                                        new OA\Property(
                                            property: "expires_in",
                                            type: "integer",
                                            description: "Registration token lifetime in seconds.",
                                            example: 600
                                        ),
                                    ]
                                )
                            ]
                        ),
                    ]
                )
            ),

            new OA\Response(
                response: 400,
                description: "Invalid, expired, already consumed handoff code, or code verifier does not match the original code challenge.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),

            new OA\Response(
                response: 422,
                description: "Validation error. The handoff code or code verifier is missing or has an invalid format.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ValidationErrorResponse"
                )
            ),
        ]
    )]
    public function exchange(OAuthMobileExchangeRequest $request)
    {
        $data = $request->validated();

        $result = $this->mobileHandoffService->consume(
            code: $data['code'],
            codeVerifier: $data['code_verifier']
        );

        if (!$result) {
            return $this->error(
                __('errors.oauth_invalid_handoff'),
                400
            );
        }

        return $this->success(
            $result,
            __('messages.oauth_exchange_successful'),
            200
        );
    }

}
