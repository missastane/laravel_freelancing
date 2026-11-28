<?php

namespace App\Http\Controllers\API\Auth;

use App\Http\Controllers\Controller;
use App\Http\Services\Auth\AuthSessionService;
use App\Http\Resources\User\AuthSessionResource;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\Request;
use Tymon\JWTAuth\Facades\JWTAuth;
use OpenApi\Attributes as OA;

class AuthSessionController extends Controller
{
    use ApiResponseTrait;
    public function __construct(
        private AuthSessionService $authSessionService
    ) {
    }

    #[OA\Get(
        path: "/api/auth/sessions",
        summary: "Retrieve list of active authentication sessions",
        description: "Retrieve a paginated list of the authenticated user's active authentication sessions. Only sessions that have not been revoked and whose expiration time has not passed are included. The current session is identified by the is_current property.",
        tags: ["Authentication", "Authentication Sessions"],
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
                description: "Number of sessions per page (default: 10, maximum: 50)",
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
                description: "A paginated list of active authentication sessions",
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(ref: "#/components/schemas/SuccessResponse"),
                        new OA\Schema(
                            properties: [
                                new OA\Property(
                                    property: "data",
                                    type: "array",
                                    items: new OA\Items(
                                        ref: "#/components/schemas/AuthSession"
                                    )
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
    public function index(Request $request)
    {
        $user = $request->user();

        $currentSessionId = (int) JWTAuth::parseToken()
            ->getPayload()
            ->get('sid');

        $perPage = min(
            max((int) $request->query('per_page', 10), 1),
            50
        );

        $sessions = $this->authSessionService->getActiveSessions(
            $user,
            $currentSessionId,
            $perPage
        );

        return $this->success(
            $sessions,
            __('messages.auth_sessions_retrieved'),
            200,
            AuthSessionResource::class
        );
    }

    #[OA\Delete(
        path: "/api/auth/sessions/{session}",
        summary: "Revoke an authentication session",
        description: "Revoke a specific active authentication session belonging to the authenticated user. All active refresh tokens associated with the selected session are also revoked. The current session can also be revoked; in that case, the current user will lose access to protected endpoints after this request completes.",
        tags: ["Authentication", "Authentication Sessions"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/XLocale'),
            new OA\Parameter(
                name: "session",
                in: "path",
                required: true,
                description: "ID of the authentication session to revoke",
                schema: new OA\Schema(
                    type: "integer",
                    example: 70
                )
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "The authentication session was successfully revoked",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/SuccessResponse"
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
                response: 404,
                description: "The requested session was not found, does not belong to the authenticated user, or is no longer active.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
        ]
    )]
    public function destroy(Request $request, int $session)
    {
        $revoked = $this->authSessionService->revokeSession(
            $request->user(),
            $session
        );

        if (!$revoked) {
            return $this->error(
                __('errors.auth_session_not_found'),
                404,
                'AUTH_SESSION_NOT_FOUND'
            );
        }

        return $this->success(
            null,
            __('messages.auth_session_revoked'),
            200
        );
    }

    #[OA\Delete(
        path: "/api/auth/sessions/others",
        summary: "Revoke all other active authentication sessions",
        description: "Revoke all active authentication sessions belonging to the authenticated user, except the current session. All active refresh tokens associated with the revoked sessions are also revoked. The current session remains active.",
        tags: ["Authentication", "Authentication Sessions"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/XLocale'),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "All other active sessions were successfully revoked",
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(ref: "#/components/schemas/SuccessResponse"),
                        new OA\Schema(
                            properties: [
                                new OA\Property(
                                    property: "data",
                                    properties: [
                                        new OA\Property(
                                            property: "revoked_count",
                                            type: "integer",
                                            example: 3,
                                            description: "Number of sessions revoked"
                                        ),
                                    ],
                                    type: "object"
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
    public function destroyOthers(Request $request)
    {
        $currentSessionId = (int) JWTAuth::parseToken()
            ->getPayload()
            ->get('sid');

        $revokedCount = $this->authSessionService->revokeOtherSessions(
            $request->user(),
            $currentSessionId
        );

        return $this->success(
            ['revoked_count' => $revokedCount],
            __('messages.other_auth_sessions_revoked'),
            200
        );
    }
}