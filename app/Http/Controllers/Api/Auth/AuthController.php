<?php

namespace App\Http\Controllers\Api\Auth;
use App\Http\Services\Auth\TrustedDeviceService;
use OpenApi\Attributes as OA;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\AuthRequest;
use App\Http\Requests\Auth\TwoFactorLoginRequest;
use App\Http\Resources\User\AdminUserResource;
use App\Http\Resources\User\UserResource;
use App\Http\Services\User\UserService;
use App\Models\User\AccountDeletionRequest;
use App\Traits\ApiResponseTrait;
use Exception;
use Illuminate\Http\Request;
use Tymon\JWTAuth\Facades\JWTAuth;

#[OA\Info(
    title: "Laravel_Freelancing API",
    version: "1.0.0",
    description: "API For Freelancing Projects",
    contact: new OA\Contact(
        email: "missastaneh@gmail.com"
    ),
    license: new OA\License(
        name: "Missastaneh",
        url: "https://opensource.org/licenses/MIT"
    )
)]
#[OA\SecurityScheme(
    securityScheme: "bearerAuth",
    type: "http",
    scheme: "bearer"
)]
#[OA\Components(
    parameters: [
        new OA\Parameter(
            parameter: "XLocale",
            name: "X-Locale",
            in: "header",
            required: false,
            description: "Preferred language for the request.",
            schema: new OA\Schema(
                type: "string",
                enum: ["fa", "en"],
                default: "en"
            )
        )
    ]
)]
class AuthController extends Controller
{
    use ApiResponseTrait;


    public function __construct(protected UserService $userService)
    {
    }

    #[OA\Post(
        path: "/api/auth/register",
        summary: "Register a new user",
        description: "This method registers a new user and sends an approval link to verify the email.",
        tags: ["Authentication"],
        parameters: [
            new OA\Parameter(ref: "#/components/parameters/XLocale"),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                ref: "#/components/schemas/RegisterRequest"
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: "Registration successful and verification link sent",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/SuccessResponse"
                )
            ),
            new OA\Response(
                response: 422,
                description: "Validation Error",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ValidationErrorResponse"
                )
            ),
            new OA\Response(
                response: 500,
                description: "Server Error",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
        ]
    )]
    public function register(AuthRequest $request)
    {
        try {
            $user = $this->userService->registerUser($request->all());
            return $this->success(null, __('messages.register_success'), 201);
        } catch (Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    #[OA\Post(
        path: "/api/auth/login",
        summary: "User Login",
        description: "Authenticate a user. If two-factor authentication is disabled, or if the user provides a valid trusted device credential, an authentication session is created and tokens are issued. If two-factor authentication is enabled and no valid trusted device credential is provided, a temporary login challenge is returned without creating an authentication session or issuing tokens. Web clients provide the trusted device credential through an HttpOnly cookie named 'trusted_device'. Mobile clients provide it through the request body. After successful authentication, web clients receive the access token in JSON and refresh/CSRF tokens through cookies. Mobile clients receive both access and refresh tokens in JSON.",
        tags: ["Authentication"],
        parameters: [
            new OA\Parameter(ref: "#/components/parameters/XLocale"),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["email", "password"],
                properties: [
                    new OA\Property(
                        property: "email",
                        type: "string",
                        format: "email",
                        example: "missastane@gmail.com"
                    ),
                    new OA\Property(
                        property: "password",
                        type: "string",
                        format: "password",
                        example: "r@mZ4Ob00r"
                    ),
                    new OA\Property(
                        property: "client_type",
                        type: "string",
                        enum: ["web", "mobile"],
                        default: "web",
                        description: "Client type. Defaults to web if omitted.",
                        example: "web"
                    ),
                    new OA\Property(
                        property: "remember_me",
                        type: "boolean",
                        default: false,
                        description: "Whether to create a persistent authentication session.",
                        example: true
                    ),
                    new OA\Property(
                        property: "trusted_device_token",
                        type: "string",
                        nullable: true,
                        maxLength: 128,
                        description: "Trusted device credential. Required in the request body only for mobile clients when using a previously trusted device. Web clients send this credential through the HttpOnly 'trusted_device' cookie.",
                        example: "a1b2c3d4..."
                    ),
                ]
            )
        ),
        responses: [

            new OA\Response(
                response: 200,
                description: "Login successful or two-factor authentication required.",
                content: new OA\JsonContent(
                    oneOf: [
                        // Normal login response.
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
                                                    description: "Returned only to mobile clients. Web clients receive this token through an HttpOnly cookie.",
                                                    example: "random_refresh_token_value"
                                                ),
                                            ]
                                        )
                                    ]
                                )
                            ]
                        ),

                        // Two-factor challenge response.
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
                response: 401,
                description: "Invalid credentials or authentication failure.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
            new OA\Response(
                response: 403,
                description: "Email address has not been verified.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
            new OA\Response(
                response: 422,
                description: "Validation Error",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ValidationErrorResponse"
                )
            ),
        ]
    )]
    public function login(AuthRequest $request)
    {
        try {
            $data = $request->validated();

            $data['client_type'] = $data['client_type'] ?? 'web';
            $data['ip_address'] = $request->ip();
            $data['user_agent'] = $request->userAgent();
            $data['trusted_device_token'] = $data['client_type'] === 'mobile'
                ? ($data['trusted_device_token'] ?? null)
                : $request->cookie('trusted_device');

            $result = $this->userService->loginUser($data);

            if (!$result['status']) {
                return $this->error($result['message'], $result['code']);
            }

            $responseData = $result['data'];

            // Two-factor authentication challenge response.
            if (!empty($responseData['requires_two_factor'])) {
                return $this->success(
                    $responseData,
                    $result['message'],
                    $result['code']
                );
            }

            // Mobile clients receive the refresh token in JSON.
            if ($data['client_type'] === 'mobile') {
                return $this->success(
                    $responseData,
                    $result['message'],
                    $result['code']
                );
            }

            // Web clients receive the refresh token through an HttpOnly cookie.
            $refreshToken = $responseData['refresh_token'];
            unset($responseData['refresh_token']);

            $response = $this->success(
                $responseData,
                $result['message'],
                $result['code']
            );

            $rememberMe = (bool) ($data['remember_me'] ?? false);

            $cookieMinutes = $rememberMe
                ? 30 * 24 * 60
                : null;

            // Generate a signed CSRF token.
            $csrfToken = app(\App\Support\CsrfToken::class)->generate();

            // Refresh token cookie: HttpOnly.
            $refreshCookie = cookie(
                'refresh_token',
                $refreshToken,
                $cookieMinutes,
                '/',
                null,
                (bool) config('session.secure'),
                true,
                false,
                config('session.same_site', 'lax')
            );

            // CSRF cookie: accessible to JavaScript.
            $csrfCookie = cookie(
                'XSRF-TOKEN',
                $csrfToken,
                $cookieMinutes,
                '/',
                null,
                (bool) config('session.secure'),
                false,
                false,
                config('session.same_site', 'lax')
            );

            return $response
                ->withCookie($refreshCookie)
                ->withCookie($csrfCookie);

        } catch (Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    #[OA\Post(
        path: '/api/auth/two-factor/verify-login',
        summary: 'Verify Two-Factor Login',
        description: 'Complete the login process by verifying a TOTP or recovery code using the login challenge token received during the initial login request. Optionally, the user can mark the current device as trusted for future logins. A custom device name can also be provided, but it is optional.',
        tags: ['Authentication'],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/XLocale'),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['challenge_token', 'code'],
                properties: [
                    new OA\Property(
                        property: 'challenge_token',
                        type: 'string',
                        example: 'a1b2c3d4e5f6789012345678901234567890abcdef1234567890abcdef1234',
                        description: 'The 64-character login challenge token received from the login endpoint.'
                    ),
                    new OA\Property(
                        property: 'code',
                        type: 'string',
                        example: '123456',
                        description: 'A 6-digit TOTP code or a 10-character recovery code.'
                    ),
                    new OA\Property(
                        property: 'trust_device',
                        type: 'boolean',
                        default: false,
                        description: 'Whether to trust the current device for future logins. If omitted, defaults to false.',
                        example: true
                    ),
                    new OA\Property(
                        property: 'device_name',
                        type: 'string',
                        nullable: true,
                        maxLength: 100,
                        description: 'Optional user-defined name for the trusted device. Only used when trust_device is true. If omitted or null, the device is stored without a custom name.',
                        example: 'My Personal Laptop'
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Two-factor authentication successful. The user is now logged in.',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(
                            property: 'status',
                            type: 'boolean',
                            example: true
                        ),
                        new OA\Property(
                            property: 'message',
                            type: 'string',
                            example: 'Welcome back, John Doe.'
                        ),
                        new OA\Property(
                            property: 'data',
                            type: 'object',
                            properties: [
                                new OA\Property(
                                    property: 'access_token',
                                    type: 'string',
                                    example: 'eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...'
                                ),
                                new OA\Property(
                                    property: 'token_type',
                                    type: 'string',
                                    example: 'bearer'
                                ),
                                new OA\Property(
                                    property: 'expires_in',
                                    type: 'integer',
                                    description: 'Access token lifetime in seconds.',
                                    example: 3600
                                ),
                                new OA\Property(
                                    property: 'refresh_token',
                                    type: 'string',
                                    nullable: true,
                                    description: 'Returned in JSON for mobile clients. For web clients, it is sent through an HttpOnly cookie.',
                                    example: 'refresh_token_example'
                                ),
                            ]
                        ),
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: 'Invalid, expired, or already consumed login challenge.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ErrorResponse'
                )
            ),
            new OA\Response(
                response: 403,
                description: 'The user email address has not been verified.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ErrorResponse'
                )
            ),
            new OA\Response(
                response: 409,
                description: 'Two-factor authentication is no longer enabled for this account.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ErrorResponse'
                )
            ),
            new OA\Response(
                response: 422,
                description: 'Invalid verification code or request validation failed.',
                content: new OA\JsonContent(
                    oneOf: [
                        new OA\Schema(ref: '#/components/schemas/ErrorResponse'),
                        new OA\Schema(ref: '#/components/schemas/ValidationErrorResponse'),
                    ]
                )
            ),
            new OA\Response(
                response: 429,
                description: 'Too many login verification attempts. Please try again later.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ErrorResponse'
                )
            ),
        ]
    )]
    public function verifyTwoFactorLogin(TwoFactorLoginRequest $request)
    {
        try {
            $result = $this->userService->completeTwoFactorLogin(
                $request->validated()['challenge_token'],
                $request->validated()['code'],
                $request->boolean('trust_device'),
                $request->userAgent(),
                $request->ip(),
                $request->validated()['device_name'] ?? null
            );

            if (!$result['status']) {
                return $this->error(
                    $result['message'],
                    $result['code'],
                );
            }

            $responseData = $result['data'];

            // Retrieve internal metadata.
            $clientType = $responseData['client_type'];
            $rememberMe = (bool) $responseData['remember_me'];
            $trustedDeviceToken = $responseData['trusted_device_token'] ?? null;

            unset(
                $responseData['client_type'],
                $responseData['remember_me'],
                $responseData['trusted_device_token']
            );

            // Mobile clients receive the refresh token in JSON.
            if ($clientType === 'mobile') {
                return $this->success(
                    $responseData,
                    $result['message'],
                    $result['code']
                );
            }

            // Web clients receive the refresh token through an HttpOnly cookie.
            $refreshToken = $responseData['refresh_token'];
            unset($responseData['refresh_token']);

            $response = $this->success(
                $responseData,
                $result['message'],
                $result['code']
            );

            $cookieMinutes = $rememberMe
                ? 30 * 24 * 60
                : null;

            $csrfToken = app(\App\Support\CsrfToken::class)->generate();

            $refreshCookie = cookie(
                'refresh_token',
                $refreshToken,
                $cookieMinutes,
                '/',
                null,
                (bool) config('session.secure'),
                true,
                false,
                config('session.same_site', 'lax')
            );

            $csrfCookie = cookie(
                'XSRF-TOKEN',
                $csrfToken,
                $cookieMinutes,
                '/',
                null,
                (bool) config('session.secure'),
                false,
                false,
                config('session.same_site', 'lax')
            );

            if ($trustedDeviceToken) {
                $trustedDeviceCookie = cookie(
                    'trusted_device',
                    $trustedDeviceToken,
                    TrustedDeviceService::TRUST_DURATION_DAYS * 24 * 60,
                    '/',
                    null,
                    (bool) config('session.secure'),
                    true,
                    false,
                    config('session.same_site', 'lax')
                );

                $response = $response->withCookie($trustedDeviceCookie);
            }

            return $response
                ->withCookie($refreshCookie)
                ->withCookie($csrfCookie);

        } catch (Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    #[OA\Post(
        path: "/api/auth/logout",
        summary: "User Logout",
        description: "Log out the authenticated user from the current device. The current authentication session and its associated refresh tokens are revoked, and the current JWT access token is invalidated. For web clients, the refresh_token and XSRF-TOKEN cookies are also cleared.",
        tags: ["Authentication"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(ref: "#/components/parameters/XLocale"),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Successful logout. For web clients, the refresh_token and XSRF-TOKEN cookies are expired.",
                headers: [
                    new OA\Header(
                        header: "Set-Cookie",
                        description: "Web clients receive expired refresh_token (HttpOnly) and XSRF-TOKEN cookies. Mobile clients do not use these cookies.",
                        schema: new OA\Schema(
                            type: "string",
                            example: "refresh_token=; Max-Age=0; HttpOnly"
                        )
                    )
                ],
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
            )
        ]
    )]
    public function logout()
    {
        try {
            $this->userService->logoutUser();

            $response = $this->success(
                null,
                __('messages.logout_successfull')
            );

            // Clear the refresh token cookie.
            $refreshCookie = cookie(
                'refresh_token',
                '',
                -1,
                '/',
                null,
                (bool) config('session.secure'),
                true,
                false,
                config('session.same_site', 'lax')
            );

            $csrfCookie = cookie(
                'XSRF-TOKEN',
                '',
                -1,
                '/',
                null,
                (bool) config('session.secure'),
                false,
                false,
                config('session.same_site', 'lax')
            );

            return $response
                ->withCookie($refreshCookie)
                ->withCookie($csrfCookie);

        } catch (Exception $e) {
            return $this->error();
        }
    }


    #[OA\Post(
        path: "/api/auth/refresh",
        summary: "Refresh Access Token",
        description: "Refresh the access token using an independent refresh token. Web clients must send the refresh_token HttpOnly cookie, the XSRF-TOKEN cookie, the matching X-CSRF-TOKEN header, and an allowed Origin header. Mobile clients must send the refresh token through the Authorization Bearer header. Exactly one refresh token source must be provided. Every successful refresh rotates the refresh token. The CSRF token remains unchanged during refresh.",
        tags: ["Authentication"],
        parameters: [
            new OA\Parameter(ref: "#/components/parameters/XLocale"),
            new OA\Parameter(
                name: "refresh_token",
                in: "cookie",
                required: false,
                description: "Web only. HttpOnly refresh token cookie. Do not send this together with the Authorization Bearer header.",
                schema: new OA\Schema(
                    type: "string",
                    example: "random_refresh_token_value"
                )
            ),
            new OA\Parameter(
                name: "XSRF-TOKEN",
                in: "cookie",
                required: false,
                description: "Web only. JavaScript-readable signed CSRF cookie.",
                schema: new OA\Schema(
                    type: "string",
                    example: "csrf_nonce.csrf_signature"
                )
            ),
            new OA\Parameter(
                name: "Authorization",
                in: "header",
                required: false,
                description: "Mobile only. Send the refresh token as a Bearer token.",
                schema: new OA\Schema(
                    type: "string",
                    example: "Bearer random_refresh_token_value"
                )
            ),
            new OA\Parameter(
                name: "X-CSRF-TOKEN",
                in: "header",
                required: false,
                description: "Web only. Must exactly match the XSRF-TOKEN cookie.",
                schema: new OA\Schema(
                    type: "string",
                    example: "csrf_nonce.csrf_signature"
                )
            ),
            new OA\Parameter(
                name: "Origin",
                in: "header",
                required: false,
                description: "Web only. Must match the configured frontend origin.",
                schema: new OA\Schema(
                    type: "string",
                    example: "http://localhost:5173"
                )
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Access token refreshed successfully. Mobile clients receive the rotated refresh token in JSON. Web clients receive it through a new HttpOnly cookie. The existing XSRF-TOKEN cookie is not rotated.",
                headers: [
                    new OA\Header(
                        header: "Set-Cookie",
                        description: "Web only. Contains the rotated refresh_token cookie with HttpOnly enabled.",
                        schema: new OA\Schema(
                            type: "string",
                            example: "refresh_token=new_random_refresh_token; HttpOnly; Path=/; SameSite=Lax"
                        )
                    )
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
                                            property: "access_token",
                                            type: "string",
                                            description: "New JWT access token.",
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
                                            description: "Rotated refresh token. Returned only to mobile clients; web clients receive it through an HttpOnly cookie.",
                                            example: "new_random_refresh_token"
                                        ),
                                    ]
                                )
                            ]
                        )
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
                description: "Invalid or disallowed request Origin.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
            new OA\Response(
                response: 419,
                description: "CSRF token mismatch. The XSRF-TOKEN cookie and X-CSRF-TOKEN header must contain the same valid signed token.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
            new OA\Response(
                response: 500,
                description: "Unexpected server error.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
        ]
    )]
    public function refresh(Request $request)
    {
        try {
            $cookieToken = $request->cookie('refresh_token');
            $bearerToken = $request->bearerToken();

            // Exactly one refresh token source must be provided.
            if (
                (empty($cookieToken) && empty($bearerToken)) ||
                (!empty($cookieToken) && !empty($bearerToken))
            ) {
                throw new \RuntimeException(
                    'Invalid refresh token request.',
                    401
                );
            }

            // Identify the client by the refresh token transport.
            if ($cookieToken) {
                $plainRefreshToken = $cookieToken;
                $clientType = 'web';
            } else {
                $plainRefreshToken = $bearerToken;
                $clientType = 'mobile';
            }

            $result = $this->userService->refresh(
                $plainRefreshToken,
                $clientType
            );

            $responseData = [
                'access_token' => $result['access_token'],
                'token_type' => 'bearer',
                'expires_in' => JWTAuth::factory()->getTTL() * 60,
            ];

            // Mobile clients receive the rotated refresh token in JSON.
            if ($clientType === 'mobile') {
                $responseData['refresh_token'] = $result['refresh_token'];

                return $this->success(
                    $responseData,
                    __('messages.refresh_token_success')
                );
            }

            // Web clients receive the rotated refresh token in an HttpOnly cookie.
            $session = $result['session'];

            $cookieMinutes = $session->remember_me
                ? max(1, now()->diffInMinutes($session->expires_at, false))
                : null;

            $response = $this->success(
                $responseData,
                __('messages.refresh_token_success')
            );

            $cookie = cookie(
                'refresh_token',
                $result['refresh_token'],
                $cookieMinutes,
                '/',
                null,
                (bool) config('session.secure'),
                true,
                false,
                config('session.same_site', 'lax')
            );

            return $response->withCookie($cookie);

        } catch (\RuntimeException $e) {
            \Log::error('Refresh Controller RuntimeException', [
                'exception' => get_class($e),
                'message' => $e->getMessage(),
                'code' => $e->getCode(),
            ]);

            return $this->error(
                $e->getMessage(),
                $e->getCode() ?: 500
            );
        } catch (Exception $e) {
            \Log::error('Refresh Controller Exception', [
                'exception' => get_class($e),
                'message' => $e->getMessage(),
            ]);

            return $this->error(
                __('errors.server_error'),
                500
            );
        }
    }

    #[OA\Get(
        path: "/api/auth/me",
        summary: "Get Auth User details",
        description: "Returns the authenticated user's details. The response schema depends on the user's account type.",
        tags: ["Authentication"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(ref: "#/components/parameters/XLocale"),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Successfully fetched Auth User details",
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(
                            ref: "#/components/schemas/SuccessResponse"
                        ),
                        new OA\Schema(
                            properties: [
                                new OA\Property(
                                    property: "data",
                                    oneOf: [
                                        new OA\Schema(ref: "#/components/schemas/User"),
                                        new OA\Schema(ref: "#/components/schemas/AdminUser"),
                                    ]
                                )
                            ]
                        ),
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: "Unauthenticated.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
        ]
    )]
    public function getMe()
    {
        $user = $this->userService->getMe();
        $resource = $user->user_type === 2 ? AdminUserResource::class : UserResource::class;
        return $this->success(
            $user->load([
                'permissions',
                'roles',
                'departments',
                'accountDeletionRequests' => function ($query) {
                    $query
                        ->where(
                            'status',
                            AccountDeletionRequest::STATUS_PENDING
                        )
                        ->latest('id');
                },
            ]),
            resource: $resource
        );
    }

}
