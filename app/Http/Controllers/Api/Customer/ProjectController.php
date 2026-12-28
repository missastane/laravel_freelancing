<?php

namespace App\Http\Controllers\Api\Customer;

use App\Exceptions\FavoriteNotExistException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Market\ProjectFilterRequest;
use App\Http\Requests\Employer\ProjectRequest;
use App\Http\Requests\Market\ProjectCheckStatusRequest;
use App\Http\Resources\Market\ProjectDetailsResource;
use App\Http\Resources\Market\ProjectResource;
use App\Http\Services\Project\ProjectService;
use App\Models\Market\File;
use App\Models\Market\Project;
use App\Traits\ApiResponseTrait;
use Exception;
use Illuminate\Support\Facades\Gate;
use OpenApi\Attributes as OA;

class ProjectController extends Controller
{
    use ApiResponseTrait;
    public function __construct(
        protected ProjectService $projectService,
    ) {

    }

    #[OA\Get(
        path: '/api/project',
        summary: 'Retrieve list of Projects',
        description: 'Retrieve list of Projects with optional category filtering. Only pending projects are returned.',
        operationId: 'getProjects',
        tags: ['Customer-Project'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                ref: '#/components/parameters/XLocale'
            ),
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
                schema: new OA\Schema(type: 'integer', minimum: 1, example: 15)
            ),
            new OA\Parameter(
                name: 'search',
                in: 'query',
                required: false,
                description: 'Search by project title',
                schema: new OA\Schema(
                    type: 'string',
                    example: "Design"
                )
            ),
            new OA\Parameter(
                name: 'sort_by',
                in: 'query',
                required: false,
                description: 'Sort projects by',
                schema: new OA\Schema(
                    type: 'string',
                    enum: ['id', 'created_at', 'updated_at', 'title'],
                    example: "id"
                )
            ),
            new OA\Parameter(
                name: 'sort_dir',
                in: 'query',
                required: false,
                description: 'Sort projects direction',
                schema: new OA\Schema(
                    type: 'string',
                    enum: ['asc', 'desc'],
                    example: "desc"
                )
            ),
            new OA\Parameter(
                name: 'category_id',
                in: 'query',
                required: false,
                description: 'Filter projects by category ID.',
                schema: new OA\Schema(
                    type: 'integer',
                    example: 1
                )
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'A paginated list of pending Projects.',
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(
                            ref: '#/components/schemas/SuccessResponse'
                        ),
                        new OA\Schema(
                            properties: [
                                new OA\Property(
                                    property: 'data',
                                    type: 'array',
                                    items: new OA\Items(
                                        ref: '#/components/schemas/ProjectSchema'
                                    )
                                )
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
            ),
            new OA\Response(
                response: 422,
                description: 'The supplied filter parameters are invalid.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ValidationErrorResponse'
                )
            ),
        ]
    )]
    public function index(ProjectFilterRequest $request)
    {
        $inputs = $request->validated();
        $inputs['status'] = 'pending';
        return $this->success($this->projectService->getProjects($inputs), resource: ProjectResource::class);
    }

    #[OA\Get(
        path: '/api/project/user-projects',
        summary: 'Retrieve list of the authenticated employer Projects',
        description: 'Retrieve a paginated list of Projects belonging to the authenticated employer with optional filtering, searching, and sorting.',
        operationId: 'getUserProjects',
        tags: ['Customer-Project'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                ref: '#/components/parameters/XLocale'
            ),
            new OA\Parameter(
                name: 'page',
                in: 'query',
                required: false,
                description: 'Page number',
                schema: new OA\Schema(
                    type: 'integer',
                    minimum: 1,
                    example: 1
                )
            ),
            new OA\Parameter(
                name: 'per_page',
                in: 'query',
                required: false,
                description: 'Number of projects per page (maximum: 100).',
                schema: new OA\Schema(
                    type: 'integer',
                    minimum: 1,
                    maximum: 100,
                    example: 15
                )
            ),
            new OA\Parameter(
                name: 'search',
                in: 'query',
                required: false,
                description: 'Search projects by title.',
                schema: new OA\Schema(
                    type: 'string',
                    example: 'Laravel'
                )
            ),
            new OA\Parameter(
                name: 'sort_by',
                in: 'query',
                required: false,
                description: 'Column used to sort projects.',
                schema: new OA\Schema(
                    type: 'string',
                    enum: ['id', 'created_at', 'updated_at', 'title'],
                    example: 'created_at'
                )
            ),
            new OA\Parameter(
                name: 'sort_dir',
                in: 'query',
                required: false,
                description: 'Sorting direction.',
                schema: new OA\Schema(
                    type: 'string',
                    enum: ['asc', 'desc'],
                    example: 'desc'
                )
            ),
            new OA\Parameter(
                name: 'status',
                in: 'query',
                required: false,
                description: 'Filter projects by status.',
                schema: new OA\Schema(
                    type: 'string',
                    enum: ['pending', 'processing', 'completed', 'canceled'],
                    example: 'processing'
                )
            ),
            new OA\Parameter(
                name: 'category_id',
                in: 'query',
                required: false,
                description: 'Filter projects by category ID.',
                schema: new OA\Schema(
                    type: 'integer',
                    example: 1
                )
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'A paginated list of the authenticated employer Projects.',
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(
                            ref: '#/components/schemas/SuccessResponse'
                        ),
                        new OA\Schema(
                            properties: [
                                new OA\Property(
                                    property: 'data',
                                    type: 'array',
                                    items: new OA\Items(
                                        ref: '#/components/schemas/ProjectSchema'
                                    )
                                )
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
                description: 'You are not authorized to access this resource.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ErrorResponse'
                )
            ),
            new OA\Response(
                response: 422,
                description: 'The supplied filter parameters are invalid.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ValidationErrorResponse'
                )
            ),
        ]
    )]
    public function userProjects(ProjectFilterRequest $request)
    {
        $projects = $this->projectService->getUserPrjects(auth()->user(), $request->validated());
        return $this->success($projects, resource: ProjectResource::class);
    }

    #[OA\Get(
        path: '/api/project/options',
        summary: 'Retrieve Project Categories and Skills Options',
        description: 'Retrieve all active Project Categories and available Skills used in Project creation and update forms.',
        operationId: 'getProjectOptions',
        tags: ['Customer-Project', 'Customer-Project/Form'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                ref: '#/components/parameters/XLocale'
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Project Categories and Skills options retrieved successfully.',
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(
                            ref: '#/components/schemas/SuccessResponse'
                        ),
                        new OA\Schema(
                            properties: [
                                new OA\Property(
                                    property: 'data',
                                    type: 'object',
                                    properties: [
                                        new OA\Property(
                                            property: 'categories',
                                            type: 'array',
                                            items: new OA\Items(
                                                ref: '#/components/schemas/ProjectCategoryOptionSchema'
                                            )
                                        ),
                                        new OA\Property(
                                            property: 'skills',
                                            type: 'array',
                                            items: new OA\Items(
                                                ref: '#/components/schemas/SkillOptionSchema'
                                            )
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
                description: "Invalid, expired, revoked, reused, or missing refresh token. Also returned when both refresh token sources are provided.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
            new OA\Response(
                response: 403,
                description: 'You are not authorized to access this resource.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ErrorResponse'
                )
            ),
        ]
    )]
    public function options()
    {
        $options = $this->projectService->options();
        return $this->success($options);
    }

    #[OA\Post(
        path: '/api/project/store',
        summary: 'Create a new Project',
        description: 'Allows an authenticated employer to create a new Project with optional file attachments and associated skills.',
        operationId: 'storeProject',
        tags: ['Customer-Project'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                ref: '#/components/parameters/XLocale'
            ),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: 'multipart/form-data',
                schema: new OA\Schema(
                    ref: '#/components/schemas/ProjectRequestSchema'
                ),
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Project created successfully.',
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(
                            ref: '#/components/schemas/SuccessResponse'
                        ),
                        new OA\Schema(
                            properties: [
                                new OA\Property(
                                    property: 'data',
                                    ref: '#/components/schemas/ProjectSchema',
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
                description: 'You are not authorized to create a project.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ErrorResponse'
                )
            ),
            new OA\Response(
                response: 422,
                description: 'The supplied project data is invalid.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ValidationErrorResponse'
                )
            ),
            new OA\Response(
                response: 429,
                description: 'The maximum allowed number of project creations has been reached.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ErrorResponse'
                )
            ),
            new OA\Response(
                response: 500,
                description: 'Internal server error.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ErrorResponse'
                )
            ),
        ]
    )]
    public function store(ProjectRequest $request)
    {
        try {
            $inputs = $request->validated();
            $project = $this->projectService->storeProject($inputs);
            return $this->success($project, __('messages.project_created'), 201, ProjectResource::class);
        } catch (Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    #[OA\Get(
        path: '/api/project/show/{project}',
        summary: 'Get details of a specific Project',
        description: 'Returns the details of a specific Project.',
        operationId: 'showProject',
        tags: ['Customer-Project', 'Customer-Project/Form'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/XLocale'),
            new OA\Parameter(
                name: 'project',
                description: 'ID of the Project to fetch.',
                in: 'path',
                required: true,
                schema: new OA\Schema(
                    type: 'integer',
                    format: 'int64'
                )
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Successfully fetched Project details.',
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(ref: '#/components/schemas/SuccessResponse'),
                        new OA\Schema(
                            properties: [
                                new OA\Property(
                                    property: 'data',
                                    ref: '#/components/schemas/ProjectSchema'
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
                response: 404,
                description: 'Project not found.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ErrorResponse'
                )
            ),
        ]
    )]
    public function show(Project $project)
    {
        $project = $this->projectService->showProject($project);
        return $this->success($project, resource: ProjectResource::class);
    }

    #[OA\Get(
        path: '/api/project/details/{project}',
        summary: 'Get detailed information and statistics of a Project',
        description: 'Returns project information along with duration and budget statistics.',
        operationId: 'viewProjectDetails',
        tags: ['Customer-Project'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/XLocale'),
            new OA\Parameter(
                name: 'project',
                description: 'ID of the Project to fetch.',
                in: 'path',
                required: true,
                schema: new OA\Schema(
                    type: 'integer',
                    format: 'int64'
                )
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Successfully fetched Project details and statistics.',
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(ref: '#/components/schemas/SuccessResponse'),
                        new OA\Schema(
                            properties: [
                                new OA\Property(
                                    property: 'data',
                                    type: 'object',
                                    properties: [
                                        new OA\Property(
                                            property: 'project',
                                            ref: '#/components/schemas/ProjectSchema'
                                        ),
                                        new OA\Property(
                                            property: 'stats',
                                            ref: '#/components/schemas/ProjectStatsSchema'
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
                description: "Invalid, expired, revoked, reused, or missing refresh token. Also returned when both refresh token sources are provided.",
                content: new OA\JsonContent(
                    ref: "#/components/schemas/ErrorResponse"
                )
            ),
            new OA\Response(
                response: 404,
                description: 'Project not found.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ErrorResponse'
                )
            ),
            new OA\Response(
                response: 429,
                description: 'Too Many Requests. Maximum project detail views reached.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ErrorResponse'
                )
            ),
        ]
    )]
    public function viewDetails(Project $project)
    {
        $data = $this->projectService->viewProjectDetails($project);
        return $this->success(
            $data,
            resource: ProjectDetailsResource::class
        );
    }

    #[OA\Post(
        path: '/api/project/add-to-favorite/{project}',
        summary: 'Add a Project to Favorites',
        description: 'Allows an authenticated freelancer to add a Project to their favorites.',
        operationId: 'addProjectToFavorite',
        tags: ['Customer-Project'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/XLocale'),
            new OA\Parameter(
                name: 'project',
                description: 'ID of the Project to add to favorites.',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer', format: 'int64')
            ),
        ],
        responses: [
            new OA\Response(
                response: 201,
                description: 'Project successfully added to favorites.',
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(ref: '#/components/schemas/SuccessResponse'),
                        new OA\Schema(properties: [
                            new OA\Property(
                                property: 'data',
                                type: 'object',
                                ref: '#/components/schemas/ProjectSchema'
                            ),
                        ])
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
                description: 'You are not authorized to perform this action.',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')
            ),
            new OA\Response(
                response: 404,
                description: 'Project not found.',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')
            ),
            new OA\Response(
                response: 500,
                description: 'Internal server error.',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')
            ),
        ]
    )]
    public function addToFavorite(Project $project)
    {
        try {
            $project = $this->projectService->addToFavorite($project);

            return $this->success(
                $project,
                __('messages.project_added_to_favorite'),
                201,
                ProjectResource::class
            );
        } catch (Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    #[OA\Delete(
        path: '/api/project/delete-favorite/{project}',
        summary: 'Remove a Project from Favorites',
        description: 'Allows an authenticated freelancer to remove a Project from their favorites.',
        operationId: 'removeProjectFromFavorites',
        tags: ['Customer-Project'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/XLocale'),
            new OA\Parameter(
                name: 'project',
                description: 'ID of the Project to remove from favorites.',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer', format: 'int64')
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Project successfully removed from favorites.',
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(ref: '#/components/schemas/SuccessResponse'),
                        new OA\Schema(properties: [
                            new OA\Property(
                                property: 'data',
                                ref: '#/components/schemas/ProjectSchema'
                            ),
                        ])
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
                description: 'You are not authorized to perform this action.',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')
            ),
            new OA\Response(
                response: 404,
                description: 'Project or favorite not found.',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')
            ),
            new OA\Response(
                response: 500,
                description: 'Internal server error.',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')
            ),
        ]
    )]
    public function removeFromFavorite(Project $project)
    {
        try {
            $project = $this->projectService->removeFavorite($project);

            return $this->success(
                $project,
                __('messages.project_removed_from_favorites'),
                resource: ProjectResource::class
            );
        } catch (FavoriteNotExistException $e) {
            throw $e;
        } catch (Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * @OA\Patch(
     *     path="/api/project/toggle-full-time/{project}",
     *     summary="Tuggle a project fulltime status by employer",
     *     description="In this method employers can Update Fulltime status of a Project",
     *     tags={"Customer-Project"},
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(
     *         name="project",
     *         in="path",
     *         description="ID of the Project to fetch",
     *         required=true,
     *         @OA\Schema(type="integer", format="int64")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="successful Project fulltime status Update",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="bool", example="true"),
     *             @OA\Property(property="message", type="string", example="پروژه به حالت تمام وقت درآمد"),
     *             @OA\Property(property="data", type="object", nullable=true)
     *         )
     *     ),
     *  @OA\Response(
     *         response=401,
     *         description="Unauthenticated",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="bool", example="false"),
     *             @OA\Property(property="message", type="string", example="جهت انجام عملیات ابتدا وارد حساب کاربری خود شوید")
     *     )),
     *      @OA\Response(
     *         response=403,
     *         description="You are not authorized to do this action.",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="شما مجاز به انجام این عملیات نیستید")
     *         )
     *     ),
     *   @OA\Response(
     *         response=404,
     *         description="route not found",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="bool", example="false"),
     *             @OA\Property(property="message", type="string", example="مسیر مورد نظر پیدا نشد")
     *     )),
     *     @OA\Response(
     *         response=500,
     *         description="internal server error",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="bool", example="false"),
     *             @OA\Property(property="message", type="string", example="خطای غیرمنتظره در سرور رخ داده است. لطفاً دوباره تلاش کنید.")
     *         )
     *     )
     * )
     */
    public function toggleFulltime(Project $project)
    {
        // if (Gate::denies('toggleFullTime')) {
        //     return $this->error('شما مجاز به انجام این عملیات نیستید. برای استفاده از این حالت باید ابتدا اشتراک خریداری فرمایید');
        // }
        // try {
        //     $message = $this->projectService->toggleFullTime($project);
        //     if ($message) {
        //         return $this->success(null, $message);
        //     }
        //     return $this->error();
        // } catch (Exception $e) {
        //     return $this->error();
        // }
    }

    #[OA\Post(
        path: '/api/project/update/{project}',
        summary: 'Update a Project',
        description: 'Allows an authenticated employer to update an existing Project.',
        operationId: 'updateProject',
        tags: ['Customer-Project'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/XLocale'),
            new OA\Parameter(
                name: 'project',
                description: 'ID of the Project to update.',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer', format: 'int64')
            ),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: 'multipart/form-data',
                schema: new OA\Schema(
                    ref: '#/components/schemas/ProjectUpdateRequestSchema'
                ),
                encoding: [
                    new OA\Encoding(
                        property: 'skills[]',
                        style: 'form',
                        explode: true
                    ),
                    new OA\Encoding(
                        property: 'files[]',
                        style: 'form',
                        explode: true
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Project successfully updated.',
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(ref: '#/components/schemas/SuccessResponse'),
                        new OA\Schema(properties: [
                            new OA\Property(
                                property: 'data',
                                ref: '#/components/schemas/ProjectSchema'
                            ),
                        ])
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
                description: 'You are not authorized to update this Project.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ErrorResponse'
                )
            ),
            new OA\Response(
                response: 404,
                description: 'Project not found.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ErrorResponse'
                )
            ),
            new OA\Response(
                response: 422,
                description: 'Validation error.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ValidationErrorResponse'
                )
            ),
            new OA\Response(
                response: 500,
                description: 'Internal server error.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ErrorResponse'
                )
            ),
        ]
    )]
    public function update(Project $project, ProjectRequest $request)
    {
        if (Gate::denies('update', $project)) {
            return $this->error(__('errors.unauthorized'), 403);
        }

        try {
            $inputs = $request->validated();

            $updatedProject = $this->projectService->updateProject($project, $inputs);

            return $this->success(
                $updatedProject,
                __('messages.project_updated'),
                resource: ProjectResource::class
            );
        } catch (Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    #[OA\Delete(
        path: '/api/project/{project}/files/{file}',
        summary: 'Delete a File of a Project',
        description: 'Allows an authenticated user to delete an existing file belonging to a specific project.',
        operationId: 'deleteProjectFile',
        tags: ['Customer-Project'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/XLocale'),
            new OA\Parameter(
                name: 'project',
                description: 'The ID of the Project.',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer', format: 'int64')
            ),
            new OA\Parameter(
                name: 'file',
                description: 'The ID of the File to be deleted. The file must belong to the specified Project.',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer', format: 'int64')
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Project file deleted successfully.',
                content: new OA\JsonContent(
                    allOf: [
                        new OA\Schema(ref: '#/components/schemas/SuccessResponse'),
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
                description: 'You are not authorized to delete this file.',
                content: new OA\JsonContent(
                    ref: '#/components/schemas/ErrorResponse'
                )
            ),
            new OA\Response(
                response: 404,
                description: 'Project or file not found, or the file does not belong to the specified project.',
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
    public function deleteFile(Project $project, File $file)
    {
        if (Gate::denies('deleteFile', $file)) {
            return $this->error(__('errors.unauthorized'), 403);
        }
        try {
            $this->projectService->deleteProjectFile($file);

            return $this->success(null, __('messages.file_deleted'));
        } catch (Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    #[OA\Delete(
        path: '/api/project/delete/{project}',
        summary: 'Delete a Project',
        description: 'Allows an authenticated employer to delete an existing Project.',
        operationId: 'deleteProject',
        tags: ['Customer-Project'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/XLocale'),
            new OA\Parameter(
                name: 'project',
                description: 'ID of the Project to be deleted.',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer', format: 'int64')
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Project deleted successfully.',
                content: new OA\JsonContent(allOf: [
                    new OA\Schema(ref: '#/components/schemas/SuccessResponse'),
                ])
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
                description: 'You are not authorized to delete this project.',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')
            ),
            new OA\Response(
                response: 404,
                description: 'Project not found.',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')
            ),
            new OA\Response(
                response: 500,
                description: 'Internal server error.',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')
            ),
        ]
    )]
    public function delete(Project $project)
    {
        try {
            if (Gate::allows('delete', $project)) {
                $this->projectService->deleteProject($project);
                return $this->success(null, __('messages.project_deleted'));
            } else {
                return $this->error(__('errors.unauthorized'), 403);
            }
        } catch (Exception $e) {
            return $this->error($e->getMessage());
        }
    }

}
