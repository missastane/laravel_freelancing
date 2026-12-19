<?php

namespace App\Http\Controllers\Api\Public;

use App\Exceptions\InvalidMobileNumberException;
use App\Exceptions\User\LimitChangeUsernameException;
use App\Exceptions\WrongCurrentPasswordException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\AboutMeRequest;
use App\Http\Requests\Profile\ChangeMobileRequest;
use App\Http\Requests\Profile\ChangePasswordRequest;
use App\Http\Requests\Profile\ChangerUsernameRequest;
use App\Http\Requests\Profile\ConfirmMobileRequest;
use App\Http\Requests\Profile\FilterLocationRequest;
use App\Http\Requests\Profile\RequestEmailChangeRequest;
use App\Http\Requests\Profile\StoreUserLocationRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Http\Resources\Locale\CityOptionResource;
use App\Http\Resources\Locale\CountryOptionResource;
use App\Http\Resources\Locale\ProvinceOptionResource;
use App\Http\Resources\User\ProfessionalProfileResource;
use App\Http\Resources\User\UserResource;
use App\Http\Services\City\CityService;
use App\Http\Services\Locale\CountryService;
use App\Http\Services\Profile\ProfileService;
use App\Http\Services\Province\ProvinceService;
use App\Http\Services\User\UserService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use OpenApi\Attributes as OA;

class ProfileController extends Controller
{
    public function __construct(
        protected ProfileService $profileService,
        protected UserService $userService,
        protected CountryService $countryService,
        protected ProvinceService $provinceService,
        protected CityService $cityService
    ) {
    }
    #[OA\Get(
        path: "/api/profile",
        summary: "Get Auth User details",
        description: "Returns the `Auth User` details",
        tags: ["Customer-Profile"],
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

                        new OA\Property(
                            property: "data",
                            ref: "#/components/schemas/ProfessionalProfile",
                            type: "object"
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
                response: 404,
                description: "Not Found",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
        ]
    )]
    public function index()
    {
        $user = $this->profileService->getBasicInfo();
        return $this->success($user, resource: ProfessionalProfileResource::class);
    }

    #[OA\Get(
        path: "/api/profile/{username}",
        summary: "Get Public Professional Profile",
        description: "Returns the public professional profile of a user identified by username.",
        tags: ["Customer-Profile"],
        parameters: [
            new OA\Parameter(
                name: "username",
                description: "Username of the profile owner",
                in: "path",
                required: true,
                schema: new OA\Schema(
                    type: "string",
                    example: "john_doe"
                )
            ),
             new OA\Parameter(
                name: "role",
                description: "Role of user",
                in: "query",
                required: true,
                schema: new OA\Schema(
                    type: "string",
                    example: "freelancer"
                )
            ),
            new OA\Parameter(ref: "#/components/parameters/XLocale"),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Successfully fetched professional profile",
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(
                            ref: "#/components/schemas/SuccessResponse"
                        ),
                        new OA\Property(
                            property: "data",
                            ref: "#/components/schemas/ProfessionalProfile",
                            type: "object"
                        )
                    ]
                )
            ),
            new OA\Response(
                response: 403,
                description: "Unauthorized. Access is denied when the profile visibility is set to `platform` and the requester is a guest, or when it is set to `private` and the requester is not the profile owner.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
            new OA\Response(
                response: 404,
                description: "User not found",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
        ]
    )]
    public function show(string $username, Request $request)
    {
        $validated = $request->validate([
            'role' => [
                'required',
                'string',
                'in:freelancer,employer',
            ],
        ]);

        $role = $validated['role'];
        $user = $this->profileService->getByUsername($username);

        if (Gate::denies('showUser', [$user, $role])) {
            return $this->error(__('errors.unauthorized'), 403);
        }

        return $this->success(
            $user,
            resource: ProfessionalProfileResource::class
        );
    }

    #[OA\Patch(
        path: "/api/profile/update",
        summary: "Updates profile information",
        description: "This method updates `Profile Information` and saves it.",
        tags: ["Customer-Profile"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(ref: "#/components/parameters/XLocale"),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: "multipart/form-data",
                schema: new OA\Schema(
                    required: ["first_name", "last_name"],
                    properties: [
                        new OA\Property(
                            property: "first_name",
                            description: "This field can only contain Persian letters and space.",
                            type: "string",
                            example: "ایمان"
                        ),
                        new OA\Property(
                            property: "last_name",
                            description: "This field can only contain Persian letters and space.",
                            type: "string",
                            example: "مدائنی"
                        ),
                        new OA\Property(property: "national_code", type: "string", example: "2730154896"),
                        new OA\Property(property: "birth_date", type: "string", format: "date-time"),
                        new OA\Property(property: "profile_photo_path", type: "string", format: "binary", nullable: true),
                        new OA\Property(property: "_method", type: "string", example: "PUT"),
                    ]
                )
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "Successful Profile update",
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(
                            ref: "#/components/schemas/SuccessResponse"
                        ),

                        new OA\Property(
                            property: "data",
                            ref: "#/components/schemas/User",
                            type: "object"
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
                response: 422,
                description: "Validation error",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ValidationErrorResponse"
                )
            ),
            new OA\Response(
                response: 500,
                description: "Internal server error",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
        ]
    )]
    public function updateBasicInfo(UpdateProfileRequest $request)
    {
        try {
            $inputs = $request->all();
            $user = $this->profileService->updateProfile($inputs);
            return $this->success($user, __('messages.profile_updated'), resource: UserResource::class);
        } catch (Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    #[OA\Patch(
        path: "/api/profile/about-me",
        summary: "Store or Update about-me details by customers",
        description: "In this method customers can Store or Update about-me details",
        tags: ["Customer-Profile"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(ref: "#/components/parameters/XLocale"),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(
                        property: "about_me",
                        description: "This field can only contain Persian and English letters, numbers, and symbols (,،?!.).",
                        type: "string",
                        pattern: "^[a-zA-Z\u0600-\u06FF0-9\s\-\،,?!.]+$",
                        example: "این درباره من است"
                    ),
                    new OA\Property(
                        property: "gender",
                        description: "1 = male, 2 = female",
                        type: "integer",
                        enum: [1, 2],
                        example: 1
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "Successful Profile Update",
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(
                            ref: "#/components/schemas/SuccessResponse"
                        ),

                        new OA\Property(
                            property: "data",
                            ref: "#/components/schemas/User",
                            type: "object"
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
                response: 422,
                description: "Validation error",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ValidationErrorResponse"
                )
            ),
            new OA\Response(
                response: 500,
                description: "Internal server error",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            )
        ]
    )]
    public function addAboutMe(AboutMeRequest $request)
    {
        try {
            $user = $this->profileService->aboutMe($request->all());
            return $this->success($user, __('messages.about_me_updated'), resource: UserResource::class);
        } catch (Exception $e) {
            return $this->error();
        }
    }

    #[OA\Patch(
        path: "/api/profile/change-password",
        summary: "Update password by customers",
        description: "In this method customers can Update their password",
        tags: ["Customer-Profile"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(ref: "#/components/parameters/XLocale"),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["current_password", "new_password", "new_password_confirmation"],
                properties: [
                    new OA\Property(property: "current_password", type: "string", minimum: 8, example: "fL520khf56"),
                    new OA\Property(property: "new_password", type: "string", minimum: 8, example: "fL520khf56"),
                    new OA\Property(property: "new_password_confirmation", type: "string", minimum: 8, example: "fL520khf56"),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "Successful Password Update",
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(
                            ref: "#/components/schemas/SuccessResponse"
                        ),

                        new OA\Property(
                            property: "data",
                            ref: "#/components/schemas/User",
                            type: "object"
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
                description: "Wrong current password",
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
            new OA\Response(
                response: 500,
                description: "Internal server error",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
        ]
    )]
    public function updatePassword(ChangePasswordRequest $request)
    {
        try {
            $user = $this->profileService->changePassword($request->all());
            return $this->success($user, __('messages.password_changed'), resource: UserResource::class);
        } catch (WrongCurrentPasswordException $e) {
            throw $e;
        } catch (Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    #[OA\Patch(
        path: "/api/profile/change-mobile",
        summary: "Updates Mobile number",
        description: "This method updates `Mobile Number` and sends verification OTP.",
        tags: ["Customer-Profile"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(ref: "#/components/parameters/XLocale"),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["id"],
                properties: [
                    new OA\Property(
                        property: "id",
                        description: "Phone number format",
                        type: "string",
                        example: "09112356987"
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "Successfully requested change of phone number",
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(
                            ref: "#/components/schemas/SuccessResponse"
                        ),
                        new OA\Property(
                            property: "data",
                            type: "object",
                            properties: [
                                new OA\Property(property: "token", type: "string", example: "345dcugdbhcjolsfdtfsgh..."),
                                new OA\Property(
                                    property: "meta",
                                    type: "object",
                                    properties: [
                                        new OA\Property(property: "next_step", type: "string", example: "redirect_to_/confirm_otp"),
                                    ]
                                ),
                            ]
                        ),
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
                response: 422,
                description: "Validation error",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ValidationErrorResponse"
                )
            ),
            new OA\Response(
                response: 500,
                description: "Internal server error",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
        ]
    )]
    public function updateMobile(ChangeMobileRequest $request)
    {
        try {
            $result = $this->profileService->changeMobile($request->validated());

            if (!$result['status']) {
                return $this->error(
                    $result['message'],
                    $result['code'],
                    'OTP_RESEND_LIMIT'
                );
            }

            return $this->success(
                $result['data'],
                $result['message'],
                $result['code']
            );

        } catch (InvalidMobileNumberException $e) {
            throw $e;
        } catch (Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    #[OA\Put(
        path: "/api/profile/confirm-mobile/{token}",
        summary: "Confirm OTP to change Mobile",
        description: "This method updates mobile if OTP code is valid.",
        tags: ["Customer-Profile"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(ref: "#/components/parameters/XLocale"),
            new OA\Parameter(
                name: "token",
                description: "Token from OTP record",
                in: "path",
                required: true,
                schema: new OA\Schema(type: "string")
            ),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["otp"],
                properties: [
                    new OA\Property(property: "otp", type: "string", example: "123456"),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "Mobile is Updated Successfully",
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(
                            ref: "#/components/schemas/SuccessResponse"
                        ),

                        new OA\Property(
                            property: "data",
                            ref: "#/components/schemas/User",
                            type: "object"
                        )
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: "OTP is Invalid",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
            new OA\Response(
                response: 409,
                description: "Mobile number has already been taken",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
            new OA\Response(
                response: 422,
                description: "Mobile number is invalid",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ValidationErrorResponse"
                )
            ),
            new OA\Response(
                response: 500,
                description: "Internal server error",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
        ]
    )]
    public function mobileConfirm($token, ConfirmMobileRequest $request)
    {
        try {
            $result = $this->profileService->confirmMobile(
                $token,
                $request->validated()
            );

            if (!$result['status']) {
                return $this->error(
                    $result['message'],
                    $result['code'],
                    'OTP_VERIFICATION_FAILED'
                );
            }

            return $this->success(
                $result['data'],
                $result['message'],
                $result['code'],
                UserResource::class
            );

        } catch (Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    #[OA\Patch(
        path: "/api/profile/change-username",
        summary: "Change auth user's username",
        description: "In this method auth users can change their username up to 2 times.",
        tags: ["Customer-Profile"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(ref: "#/components/parameters/XLocale"),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["username"],
                properties: [
                    new OA\Property(property: "username", type: "string", example: "12v34Kf56"),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "Username is Updated Successfully",
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(
                            ref: "#/components/schemas/SuccessResponse"
                        ),

                        new OA\Property(
                            property: "data",
                            ref: "#/components/schemas/User",
                            type: "object"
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
                description: "Limit Exceeded",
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
            new OA\Response(
                response: 500,
                description: "Internal server error",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
        ]
    )]
    public function changeUsername(ChangerUsernameRequest $request)
    {
        try {
            $user = $this->profileService->changeUsername($request->all());
            return $this->success($user, __('messages.username_updated'), resource: UserResource::class);
        } catch (LimitChangeUsernameException $e) {
            throw $e;
        } catch (Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    #[OA\Post(
        path: '/api/profile/change-email',
        summary: 'Request email change',
        description: 'Submit a request to change the authenticated user email. The current password is required, and a verification link will be sent to the new email address.',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['email', 'current_password'],
                properties: [
                    new OA\Property(
                        property: 'email',
                        type: 'string',
                        format: 'email',
                        example: 'new@example.com'
                    ),
                    new OA\Property(
                        property: 'current_password',
                        type: 'string',
                        format: 'password',
                        example: 'CurrentPassword123'
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Email change verification link sent successfully.',
                content: new OA\JsonContent(ref: "#/components/schemas/SuccessResponse")
            ),
            new OA\Response(
                response: 401,
                description: "Invalid, expired, revoked, reused, or missing refresh token. Also returned when both refresh token sources are provided.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
            new OA\Response(
                response: 409,
                description: 'The email address is already in use or a conflicting request exists.',
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
            new OA\Response(
                response: 422,
                description: "Validation error.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ValidationErrorResponse"
                )
            ),
        ]
    )]
    public function requestEmailChange(RequestEmailChangeRequest $request)
    {
        try {
            $result = $this->userService->requestEmailChange(
                auth()->user(),
                $request->input('email'),
                $request->input('current_password')
            );

            if (!$result['status']) {
                return $this->error(
                    $result['message'],
                    $result['code']
                );
            }

            return $this->success(
                null,
                $result['message']
            );
        } catch (Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    #[OA\Get(
        path: "/api/profile/location-options",
        summary: "Get location options",
        description: "Returns available countries, provinces, and cities for the authenticated user's profile location form. Only active countries are returned. Provinces can optionally be filtered by country_id, and cities can optionally be filtered by province_id. Both filters work independently. If both parameters are provided, province_id must belong to the specified country_id.",
        tags: ["Customer-Profile"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(ref: "#/components/parameters/XLocale"),
            new OA\Parameter(
                name: "country_id",
                in: "query",
                required: false,
                description: "Optional country ID used to filter provinces. If omitted, all provinces are returned. When provided, only provinces belonging to the specified country are returned.",
                schema: new OA\Schema(type: "integer", example: 1)
            ),
            new OA\Parameter(
                name: "province_id",
                in: "query",
                required: false,
                description: "Optional province ID used to filter cities. If omitted, all cities are returned. When provided, only cities belonging to the specified province are returned. If country_id is also provided, the specified province must belong to that country.",
                schema: new OA\Schema(type: "integer", example: 5)
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Location options retrieved successfully",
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
                                            property: "countries",
                                            type: "array",
                                            items: new OA\Items(
                                                ref: "#/components/schemas/CountryOptionSchema"
                                            )
                                        ),
                                        new OA\Property(
                                            property: "provinces",
                                            type: "array",
                                            items: new OA\Items(
                                                ref: "#/components/schemas/ProvinceOptionSchema"
                                            )
                                        ),
                                        new OA\Property(
                                            property: "cities",
                                            type: "array",
                                            items: new OA\Items(
                                                ref: "#/components/schemas/CityOptionSchema"
                                            )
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
                response: 422,
                description: "Validation error. Returned when country_id or province_id is invalid, or when province_id does not belong to the specified country_id.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ValidationErrorResponse"
                )
            ),
            new OA\Response(
                response: 500,
                description: "Internal server error",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
        ]
    )]
    public function getLocationOptions(FilterLocationRequest $request)
    {
        $data = $request->validated();
        $countries = $this->countryService->countryOptions();
        $provinces = $this->provinceService->provinceOptions($data['country_id'] ?? null);
        $cities = $this->cityService->cityOptions($data['province_id'] ?? null);
        return $this->success(
            [
                'countries' => CountryOptionResource::collection($countries),
                'provinces' => ProvinceOptionResource::collection($provinces),
                'cities' => CityOptionResource::collection($cities)
            ],
        );
    }

    #[OA\Patch(
        path: "/api/profile/location",
        summary: "Change authenticated user's location",
        description: "Creates or updates the authenticated user's profile location. If the user does not have an existing location record, a new record is created; otherwise, the existing record is updated. country_id is required, while province_id and city_id are optional. If province_id is provided, it must belong to the selected country. If city_id is provided, it must belong to the selected province.",
        tags: ["Customer-Profile"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(ref: "#/components/parameters/XLocale"),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["country_id"],
                properties: [
                    new OA\Property(
                        property: "country_id",
                        type: "integer",
                        description: "ID of the selected active country. This field is required.",
                        example: 1
                    ),
                    new OA\Property(
                        property: "province_id",
                        type: "integer",
                        nullable: true,
                        description: "ID of the selected province. This field is optional. If provided, the province must belong to the selected country.",
                        example: 5
                    ),
                    new OA\Property(
                        property: "city_id",
                        type: "integer",
                        nullable: true,
                        description: "ID of the selected city. This field is optional. If provided, the city must belong to the selected province. Therefore, province_id must also be provided.",
                        example: 25
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "User location created or updated successfully",
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(
                            ref: "#/components/schemas/SuccessResponse"
                        ),
                        new OA\Schema(
                            properties: [
                                new OA\Property(
                                    property: "data",
                                    ref: "#/components/schemas/User",
                                    type: "object"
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
                response: 422,
                description: "Validation error. Returned when country_id is missing or invalid, the selected country is inactive, province_id does not belong to country_id, or city_id does not belong to province_id.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ValidationErrorResponse"
                )
            ),
            new OA\Response(
                response: 500,
                description: "Internal server error",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
        ]
    )]
    public function changeLocation(StoreUserLocationRequest $request)
    {
        try {
            $user = $this->profileService->changeLocation(
                $request->validated()
            );

            return $this->success(
                $user,
                __('messages.location_updated'),
                resource: UserResource::class
            );
        } catch (Exception $e) {
            return $this->error($e->getMessage());
        }
    }
}
