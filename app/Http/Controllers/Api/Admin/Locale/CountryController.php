<?php

namespace App\Http\Controllers\Api\Admin\Locale;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Locale\CountryRequest;
use App\Http\Requests\SearchRequest;
use App\Http\Resources\Locale\CountryOptionResource;
use App\Http\Resources\Locale\CountryResource;
use App\Http\Services\Locale\CountryService;
use App\Models\Locale\Country;
use OpenApi\Attributes as OA;

class CountryController extends Controller
{
    public function __construct(protected CountryService $countryService)
    {
    }

    #[OA\Get(
        path: '/api/admin/locale/country',
        summary: 'Retrieve list of all Countries',
        description: 'Retrieve a paginated list of all `Countries`, with optional search by name or country code.',
        operationId: 'listCountries',
        tags: ['Country'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(ref: "#/components/parameters/XLocale"),
            new OA\Parameter(
                name: 'page',
                in: 'query',
                required: false,
                description: 'Page number',
                schema: new OA\Schema(type: 'integer', example: 1)
            ),
            new OA\Parameter(
                name: 'per_page',
                in: 'query',
                required: false,
                description: 'Number of countries per page',
                schema: new OA\Schema(type: 'integer', minimum: 1, example: 15)
            ),
            new OA\Parameter(
                name: 'search',
                in: 'query',
                required: false,
                description: 'Search by country name or code',
                schema: new OA\Schema(type: 'string', example: 'Iran')
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'A paginated list of Countries',
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(ref: '#/components/schemas/SuccessResponse'),
                        new OA\Schema(
                            properties: [
                                new OA\Property(
                                    property: 'data',
                                    type: 'array',
                                    items: new OA\Items(
                                        ref: '#/components/schemas/CountrySchema'
                                    )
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
                response: 403,
                description: 'You are not authorized to do this action.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ErrorResponse'
                )
            )
        ]
    )]
    public function index(SearchRequest $request)
    {
        $perPage = $request->integer('per_page', 15);
        $search = $request->validated('search');
        $countries = $this->countryService->getCountries($search, $perPage);
        return $this->success($countries, resource: CountryResource::class);
    }

    #[OA\Get(
        path: '/api/admin/locale/country/options',
        summary: 'Retrieve active countries options',
        description: 'Retrieve a list of active countries for selection fields. Only id, name, and code are returned. This endpoint does not support pagination or search.',
        operationId: 'getCountryOptions',
        tags: ['Country'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(ref: "#/components/parameters/XLocale"),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'List of active countries options',
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(ref: '#/components/schemas/SuccessResponse'),
                        new OA\Schema(
                            properties: [
                                new OA\Property(
                                    property: 'data',
                                    type: 'array',
                                    items: new OA\Items(
                                        ref: '#/components/schemas/CountryOptionSchema'
                                    )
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
                response: 403,
                description: 'You are not authorized to do this action.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ErrorResponse'
                )
            )
        ]
    )]
    public function options()
    {
        $countries = $this->countryService->countryOptions();
        return $this->success(
            $countries,
            resource: CountryOptionResource::class
        );
    }

    #[OA\Get(
        path: '/api/admin/locale/country/show/{country}',
        summary: 'Retrieve a specific Country',
        description: 'Retrieve details of a specific `Country` by its ID.',
        operationId: 'showCountry',
        tags: ['Country'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(ref: "#/components/parameters/XLocale"),
            new OA\Parameter(
                name: 'country',
                in: 'path',
                required: true,
                description: 'Country ID',
                schema: new OA\Schema(type: 'integer', example: 1)
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Country details retrieved successfully',
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(ref: '#/components/schemas/SuccessResponse'),
                        new OA\Schema(
                            properties: [
                                new OA\Property(
                                    property: 'data',
                                    ref: '#/components/schemas/CountrySchema'
                                ),
                            ]
                        ),
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: 'Unauthenticated or invalid authentication token.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ErrorResponse'
                )
            ),
            new OA\Response(
                response: 403,
                description: 'You are not authorized to do this action.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ErrorResponse'
                )
            ),
            new OA\Response(
                response: 404,
                description: 'Country not found.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ErrorResponse'
                )
            )
        ]
    )]
    public function show(Country $country)
    {
        $country = $this->countryService->show($country);
        return $this->success($country, resource: CountryResource::class);
    }

    #[OA\Post(
        path: '/api/admin/locale/country/store',
        summary: 'Create a new Country',
        description: 'This method creates a new `Country` and stores it.',
        operationId: 'storeCountry',
        tags: ['Country'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(ref: "#/components/parameters/XLocale"),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                ref: '#/components/schemas/CountryRequestSchema'
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Successful Country creation',
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(ref: '#/components/schemas/SuccessResponse'),
                        new OA\Schema(
                            properties: [
                                new OA\Property(
                                    property: 'data',
                                    ref: '#/components/schemas/CountrySchema'
                                ),
                            ]
                        ),
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: "Invalid, expired, revoked, reused, or missing refresh token.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
            new OA\Response(
                response: 403,
                description: 'You are not authorized to do this action.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ErrorResponse'
                )
            ),
            new OA\Response(
                response: 422,
                description: 'Validation error',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ValidationErrorResponse'
                )
            ),
            new OA\Response(
                response: 500,
                description: 'Internal server error',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ErrorResponse'
                )
            ),
        ]
    )]
    public function store(CountryRequest $request)
    {
        $data = $request->validated();
        $country = $this->countryService->strore($data);
        return $this->success(
            $country,
            __('messages.country_created'),
            201,
            resource: CountryResource::class
        );
    }

    #[OA\Put(
        path: '/api/admin/locale/country/update/{country}',
        summary: 'Updates an existing Country',
        description: 'This method updates an existing `Country` and saves the changes.',
        operationId: 'updateCountry',
        tags: ['Country'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(ref: "#/components/parameters/XLocale"),
            new OA\Parameter(
                name: 'country',
                in: 'path',
                required: true,
                description: 'ID of the Country to update',
                schema: new OA\Schema(type: 'integer', format: 'int64', example: 1)
            ),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                ref: '#/components/schemas/CountryRequestSchema'
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Successful Country update',
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(ref: '#/components/schemas/SuccessResponse'),
                        new OA\Schema(
                            properties: [
                                new OA\Property(
                                    property: 'data',
                                    ref: '#/components/schemas/CountrySchema'
                                ),
                            ]
                        ),
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: 'Unauthenticated or invalid authentication token.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ErrorResponse'
                )
            ),
            new OA\Response(
                response: 403,
                description: 'You are not authorized to do this action.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ErrorResponse'
                )
            ),
            new OA\Response(
                response: 404,
                description: 'Country not found.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ErrorResponse'
                )
            ),
            new OA\Response(
                response: 422,
                description: 'Validation error',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ValidationErrorResponse'
                )
            ),
            new OA\Response(
                response: 500,
                description: 'Internal server error',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ErrorResponse'
                )
            ),
        ]
    )]
    public function update(Country $country, CountryRequest $request)
    {
        $data = $request->validated();
        $country = $this->countryService->update($country, $data);
        return $this->success(
            $country,
            __('messages.country_updated'),
            200,
            CountryResource::class
        );
    }

    #[OA\Patch(
        path: "/api/admin/locale/country/toggle-activation/{country}",
        summary: "Toggle country activation status",
        description: "Toggles the activation status of a country. Active countries are available for selection, while inactive countries are excluded.",
        security: [["bearerAuth" => []]],
        tags: ["Country"],
        parameters: [
            new OA\Parameter(
                name: "country",
                description: "Country ID",
                in: "path",
                required: true,
                schema: new OA\Schema(type: "integer", example: 1)
            ),
            new OA\Parameter(ref: "#/components/parameters/XLocale")
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Country activation status toggled successfully",
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(ref: "#/components/schemas/SuccessResponse"),
                        new OA\Schema(
                            properties: [
                                new OA\Property(
                                    property: "data",
                                    ref: "#/components/schemas/CountrySchema",
                                    type: "object"
                                )
                            ]
                        )
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: 'Unauthenticated or invalid authentication token.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ErrorResponse'
                )
            ),
            new OA\Response(
                response: 403,
                description: 'You are not authorized to do this action.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ErrorResponse'
                )
            ),
            new OA\Response(
                response: 404,
                description: "Country not found",
                content: new OA\JsonContent(ref: "#/components/schemas/ErrorResponse")
            )
        ]
    )]
    public function toggleActivation(Country $country)
    {
        $result = $this->countryService->toggleActivation($country);
        return $this->success(
            $result['data'],
            $result['message'],
            200,
            resource: CountryResource::class
        );
    }

    #[OA\Delete(
        path: '/api/admin/locale/country/delete/{country}',
        summary: 'Delete a Country',
        description: 'This endpoint allows the user to delete an existing Country. A Country cannot be deleted if it has associated Provinces.',
        operationId: 'deleteCountry',
        tags: ['Country'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(ref: "#/components/parameters/XLocale"),
            new OA\Parameter(
                name: 'country',
                in: 'path',
                required: true,
                description: 'The ID of the Country to be deleted',
                schema: new OA\Schema(type: 'integer', format: 'int64', example: 1)
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Country deleted successfully',
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(ref: '#/components/schemas/SuccessResponse'),
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: 'Unauthenticated or invalid authentication token.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ErrorResponse'
                )
            ),
            new OA\Response(
                response: 403,
                description: 'You are not authorized to do this action.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ErrorResponse'
                )
            ),
            new OA\Response(
                response: 404,
                description: 'Country not found.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ErrorResponse'
                )
            ),
            new OA\Response(
                response: 409,
                description: 'Country cannot be deleted because it has associated Provinces.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ErrorResponse'
                )
            ),
            new OA\Response(
                response: 500,
                description: 'Internal server error',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ErrorResponse'
                )
            ),
        ]
    )]
    public function delete(Country $country)
    {
        $this->countryService->delete($country);
        return $this->success(
            null,
            __('messages.country_deleted'),
            200
        );
    }

}