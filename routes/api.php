<?php

use App\Http\Controllers\Api\Admin\Content\CommentController;
use App\Http\Controllers\Api\Admin\Content\FaqController;
use App\Http\Controllers\Api\Admin\Locale\CountryController;
use App\Http\Controllers\Api\Admin\Market\ConversationController;
use App\Http\Controllers\Api\Admin\Market\FeatureTypeController;
use App\Http\Controllers\Api\Admin\Market\PaymentController;
use App\Http\Controllers\Api\Admin\Market\WalletController;
use App\Http\Controllers\Api\Admin\Ticket\TicketPriorityController;
use App\Http\Controllers\Api\Admin\User\ArbitrationRequestController;
use App\Http\Controllers\API\Auth\AuthSessionController;
use App\Http\Controllers\Api\Auth\OAuthController;
use App\Http\Controllers\Api\Auth\TwoFactorController;
use App\Http\Controllers\Api\Customer\CommentController as CustomerCommentController;
use App\Http\Controllers\API\Admin\Content\PostCategoryController;
use App\Http\Controllers\API\Admin\Content\PostController;
use App\Http\Controllers\API\Admin\Content\TagController;
use App\Http\Controllers\API\Admin\Locale\CityController;
use App\Http\Controllers\Api\Admin\Market\OrderController;
use App\Http\Controllers\Api\Customer\FinalFileController;
use App\Http\Controllers\Api\Customer\OptionsController;
use App\Http\Controllers\Api\Customer\OrderController as CustomerOrderController;
use App\Http\Controllers\API\Admin\Market\ProjectCategoryController;
use App\Http\Controllers\API\Admin\Market\ProjectController;
use App\Http\Controllers\Api\Admin\Market\SubScriptionController;
use App\Http\Controllers\Api\Customer\SubScriptionController as CustomerSubScriptionController;
use App\Http\Controllers\Api\Admin\Market\WalletTransactionController;
use App\Http\Controllers\Api\Admin\Ticket\TicketController;
use App\Http\Controllers\Api\Admin\Ticket\TicketDepartmentController;
use App\Http\Controllers\Api\Admin\User\DisputeRequestController;
use App\Http\Controllers\Api\Customer\DisputeRequestController as CustomerDisputeRequestController;
use App\Http\Controllers\Api\Admin\User\NotificationController;
use App\Http\Controllers\Api\Customer\FavoriteController;
use App\Http\Controllers\Api\Customer\OrderCommentController;
use App\Http\Controllers\Api\Customer\PaymentController as CustomerPaymentController;
use App\Http\Controllers\Api\Customer\PostCommentController;
use App\Http\Controllers\Api\Customer\UserRatingController;
use App\Http\Controllers\Api\Customer\UserSkillController;
use App\Http\Controllers\Api\Customer\WalletTransactionController as CustomerWalletTransactionController;
use App\Http\Controllers\API\Customer\ProjectController as CustomerProjectController;
use App\Http\Controllers\API\Admin\Market\ProposalController;
use App\Http\Controllers\API\Customer\ProposalController as CustomerProposalController;
use App\Http\Controllers\API\Admin\Market\SkillController;
use App\Http\Controllers\Api\Public\AccountDeletionController;
use App\Http\Controllers\Api\Public\ActivityLogController;
use App\Http\Controllers\Api\Public\ConnectedAccountController;
use App\Http\Controllers\API\Public\ProfileController;
use App\Http\Controllers\Api\Admin\Setting\SettingController;
use App\Http\Controllers\Api\Admin\User\AdminUserController;
use App\Http\Controllers\Api\Admin\User\CustomerController;
use App\Http\Controllers\API\Admin\User\PermissionController;
use App\Http\Controllers\API\Admin\User\RoleController;
use App\Http\Controllers\API\Auth\AuthController;
use App\Http\Controllers\API\Auth\EmailVerificationController;
use App\Http\Controllers\API\Auth\PasswordResetController;
use App\Http\Controllers\Api\Customer\MessageController;
use App\Http\Controllers\Api\Customer\NotificationController as CustomerNotificationController;
use App\Http\Controllers\Api\Customer\TicketController as CustomerTicketController;
use App\Http\Controllers\Api\Customer\UserEducationController;
use App\Http\Controllers\Api\Customer\UserExperienceController;
use App\Http\Controllers\Api\Customer\UserPortfolioController;
use App\Http\Controllers\Api\Customer\WithdrawalRequestController as CustomerWithdrawalRequestController;
use App\Http\Controllers\Api\Admin\Market\WithdrawalController;
use App\Http\Controllers\Api\FileController;
use App\Http\Controllers\Api\Auth\TrustedDeviceController;
use App\Http\Controllers\Api\Public\UserLoginAlertSettingController;
use App\Http\Controllers\Api\Public\UserNotificationCategorySettingController;
use App\Http\Controllers\Api\Public\UserNotificationSettingController;
use App\Http\Controllers\Api\Public\UserPrivacySettingController;
use App\Http\Controllers\LocaleController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\Admin\Locale\ProvinceController;
use App\Http\Controllers\Api\Customer\WalletController as CustomerWalletController;

Route::prefix('admin')->middleware(['auth:api', 'admin'])->group(function () {
    Route::prefix('content')->group(function () {

        Route::prefix('category')->group(function () {
            Route::get('/', [PostCategoryController::class, 'index'])->name('admin.category.tag');
            Route::get('/search', [PostCategoryController::class, 'search'])->name('admin.content.category.search');
            Route::get('/show/{category}', [PostCategoryController::class, 'show'])->name('admin.content.category.show');
            Route::post('/store', [PostCategoryController::class, 'store'])->name('admin.content.category.store');
            Route::put('/update/{category}', [PostCategoryController::class, 'update'])->name('admin.content.category.update');
            Route::delete('/delete/{category}', [PostCategoryController::class, 'delete'])->name('admin.content.category.delete');
        });
        Route::prefix('comment')->group(function () {
            Route::get('/', [CommentController::class, 'index']);
            Route::patch('/status/{comment}', [CommentController::class, 'toggleStatus']);
            Route::patch('/seen/{comment}', [CommentController::class, 'toggleSeen']);
            Route::patch('/approved/{comment}', [CommentController::class, 'toggleApproved']);
            Route::post('/reply/{comment}', [CommentController::class, 'reply']);
            Route::get('/show/{comment}', [CommentController::class, 'show']);
            Route::delete('/delete/{comment}', [CommentController::class, 'delete']);
        });
        Route::prefix('faq')->group(function () {
            Route::get('/', [FaqController::class, 'index']);
            Route::post('/store', [FaqController::class, 'store']);
            Route::get('/show/{faq}', [FaqController::class, 'show']);
            Route::put('/update/{faq}', [FaqController::class, 'update']);
            Route::delete('/delete/{faq}', [FaqController::class, 'delete']);
        });
        Route::prefix('post')->group(function () {
            Route::get('/', [PostController::class, 'index'])->name('admin.post.tag');
            Route::get('/options', [PostController::class, 'options'])->name('admin.content.post.options');
            Route::get('/search', [PostController::class, 'search'])->name('admin.content.post.search');
            Route::get('/show/{post}', [PostController::class, 'show'])->name('admin.content.post.show');
            Route::post('/store', [PostController::class, 'store'])->name('admin.content.post.store');
            Route::patch('/status/{post}', [PostController::class, 'status'])->name('admin.content.post.status');
            Route::put('/update/{post}', [PostController::class, 'update'])->name('admin.content.post.update');
            Route::delete('/delete/{post}', [PostController::class, 'delete'])->name('admin.content.post.delete');
            Route::delete('/delete-file/{file}', [PostController::class, 'deleteFile'])->name('admin.content.post.delete-file');
        });
        Route::prefix('tag')->group(function () {
            Route::get('/', [TagController::class, 'index'])->name('admin.content.tag');
            Route::get('/search', [TagController::class, 'search'])->name('admin.content.tag.search');
            Route::get('/show/{tag}', [TagController::class, 'show'])->name('admin.content.tag.show');
            Route::post('/store', [TagController::class, 'store'])->name('admin.content.tag.store');
            Route::put('/update/{tag}', [TagController::class, 'update'])->name('admin.content.tag.update');
            Route::delete('/delete/{tag}', [TagController::class, 'delete'])->name('admin.content.tag.delete');
        });
    });
    Route::prefix('conversation')->group(function () {
        Route::get('/{conversation}/messages', [ConversationController::class, 'index']);
    });

    Route::prefix('locale')->group(function () {

        Route::prefix('country')->group(function () {
            Route::get('/', [CountryController::class, 'index'])->name('admin.locale.country');
            Route::get('/options', [CountryController::class, 'options'])->name('admin.locale.country.options');
            Route::get('/show/{country}', [CountryController::class, 'show'])->name('admin.locale.country.show');
            Route::post('/store', [CountryController::class, 'store'])->name('admin.locale.country.store');
            Route::put('/update/{country}', [CountryController::class, 'update'])->name('admin.locale.country.update');
            Route::patch('/toggle-activation/{country}', [CountryController::class, 'toggleActivation'])->name('admin.locale.country.toggleActivation');
            Route::delete('/delete/{country}', [CountryController::class, 'delete'])->name('admin.locale.country.delete');
        });

        Route::prefix('province')->group(function () {
            Route::get('/', [ProvinceController::class, 'index'])->name('admin.locale.province');
            Route::get('/show/{province}', [ProvinceController::class, 'show'])->name('admin.locale.province.show');
            Route::post('/store', [ProvinceController::class, 'store'])->name('admin.locale.province.store');
            Route::put('/update/{province}', [ProvinceController::class, 'update'])->name('admin.locale.province.update');
            Route::delete('/delete/{province}', [ProvinceController::class, 'delete'])->name('admin.locale.province.delete');
        });

        Route::prefix('city')->group(function () {
            Route::get('/{province}', [CityController::class, 'index'])->name('admin.locale.city');
            Route::get('/show/{city}', [CityController::class, 'show'])->name('admin.locale.city.show');
            Route::post('/store/{province}', [CityController::class, 'store'])->name('admin.locale.city.store');
            Route::put('/update/{city}', [CityController::class, 'update'])->name('admin.locale.city.update');
            Route::delete('/delete/{city}', [CityController::class, 'delete'])->name('admin.locale.city.delete');
        });

    });
    Route::prefix('market')->group(function () {
        Route::prefix('feature')->group(function () {
            Route::get('/', [FeatureTypeController::class, 'index']);
            Route::post('/store', [FeatureTypeController::class, 'store']);
            Route::get('/show/{featureType}', [FeatureTypeController::class, 'show']);
            Route::put('/update/{featureType}', [FeatureTypeController::class, 'update']);
            Route::delete('/delete/{featureType}', [FeatureTypeController::class, 'delete']);
        });
        Route::prefix('order')->group(function () {
            Route::get('/', [OrderController::class, 'index']);
            Route::get('/user-orders/{user}', [OrderController::class, 'getUserOrders']);
            Route::get('/show/{order}', [OrderController::class, 'show']);
            Route::get('/final-files/{order}', [OrderController::class, 'getOrderFinalFiles']);
        });
        Route::prefix('payment')->group(function () {
            Route::get('/', [PaymentController::class, 'index']);
            Route::get('/show/{payment}', [PaymentController::class, 'show']);
        });
        Route::prefix('project-category')->group(function () {
            Route::get('/', [ProjectCategoryController::class, 'index'])->name('admin.market.project-category');
            Route::get('/search', [ProjectCategoryController::class, 'search'])->name('admin.market.project-category.search');
            Route::get('/show/{projectCategory}', [ProjectCategoryController::class, 'show'])->name('admin.market.project-category.show');
            Route::post('/store', [ProjectCategoryController::class, 'store'])->name('admin.market.project-category.store');
            Route::patch('/status/{projectCategory}', [ProjectCategoryController::class, 'toggleStatus'])->name('admin.market.project-category.status');
            Route::patch('/show-in-menu/{projectCategory}', [ProjectCategoryController::class, 'toggleShowInMenu'])->name('admin.market.project-category.show-in-menu');
            Route::put('/update/{projectCategory}', [ProjectCategoryController::class, 'update'])->name('admin.market.project-category.update');
            Route::delete('/delete/{projectCategory}', [ProjectCategoryController::class, 'delete'])->name('admin.market.project-category.delete');
        });
        Route::prefix('project')->group(function () {
            Route::get('/', [ProjectController::class, 'index'])->name('admin.market.project');
            Route::get('/show/{project}', [ProjectController::class, 'show'])->name('admin.market.project.show');
            Route::delete('/delete/{project}', [ProjectController::class, 'delete'])->name('admin.market.project.delete');
        });
        Route::prefix('proposal')->group(function () {
            Route::get('/', [ProposalController::class, 'index']);
            Route::get('/show/{proposal}', [ProposalController::class, 'show']);
            Route::delete('/delete/{proposal}', [ProposalController::class, 'delete']);
        });
        Route::prefix('skill')->group(function () {
            Route::get('/', [SkillController::class, 'index'])->name('admin.market.skill');
            Route::get('/show/{skill}', [SkillController::class, 'show'])->name('admin.market.skill.show');
            Route::post('/store', [SkillController::class, 'store'])->name('admin.market.skill.store');
            Route::put('/update/{skill}', [SkillController::class, 'update'])->name('admin.market.skill.update');
            Route::delete('/delete/{skill}', [SkillController::class, 'delete'])->name('admin.market.skill.delete');
        });
        Route::prefix('subscription')->group(function () {
            Route::get('/', [SubScriptionController::class, 'index']);
            Route::post('/store', [SubScriptionController::class, 'store']);
            Route::get('/show/{subscription}', [SubScriptionController::class, 'show']);
            Route::put('/update/{subscription}', [SubScriptionController::class, 'update']);
            Route::delete('/delete-feature/{subscriptionFeature}', [SubScriptionController::class, 'deleteFeature']);
            Route::delete('/delete/{subscription}', [SubScriptionController::class, 'delete']);
        });
        Route::prefix('wallet')->group(function () {
            Route::get('/', [WalletController::class, 'showWallet']);
        });
        Route::prefix('wallet-transaction')->group(function () {
            Route::get('/', [WalletTransactionController::class, 'index']);
            Route::get('/user-transactions', [WalletTransactionController::class, 'getUserTransactions']);
            Route::get('/show-wallet', [WalletTransactionController::class, 'showWallet']);
        });
        Route::prefix('wallet-transaction')->group(function () {
            Route::get('/', [WalletTransactionController::class, 'index']);
            Route::get('/show/{withdrawal}', [WalletTransactionController::class, 'show']);
            Route::put('/paid/{withdrawal}', [WalletTransactionController::class, 'changeRequestToPaid']);
            Route::patch('/reject/{withdrawal}', [WalletTransactionController::class, 'rejectRequest']);
        });
    });
    Route::prefix('setting')->group(function () {
        Route::get('/', [SettingController::class, 'index'])->name('admin.setting');
        Route::put('/update', [SettingController::class, 'update'])->name('admin.setting.update');
    });
    Route::prefix('user')->group(function () {

        Route::prefix('admin-user')->group(function () {
            Route::get('/', [AdminUserController::class, 'index'])->name('admin.user.admin-user');
            Route::get('/options', [AdminUserController::class, 'options'])->name('admin.user.admin-user.options');
            Route::post('/store', [AdminUserController::class, 'store'])->name('admin.user.admin-user.store');
            Route::middleware('adminity')->group(function () {
                Route::get('/show/{admin}', [AdminUserController::class, 'show'])->name('admin.user.admin-user.show');
                Route::patch('/activation/{admin}', [AdminUserController::class, 'activation'])->name('admin.user.admin-user.activation');
                Route::put('/update/{admin}', [AdminUserController::class, 'update'])->name('admin.user.admin-user.update');
                Route::delete('/delete/{admin}', [AdminUserController::class, 'delete'])->name('admin.user.admin-user.delete');
                Route::post('/roles/{admin}/store', [AdminUserController::class, 'rolesStore'])->name('admin.user.admin-user.rolesStore');
                Route::post('/permissions/{admin}/store', [AdminUserController::class, 'permissionsStore'])->name('admin.user.admin-user.permissionsStore');
                Route::post('/departments/{admin}/store', [AdminUserController::class, 'departmentsStore'])->name('admin.user.admin-user.departmentsStore');
            });
        });
        Route::prefix('arbitration-request')->group(function () {
            Route::get('/', [ArbitrationRequestController::class, 'index']);
            Route::get('/show/{arbitrationRequest}', [ArbitrationRequestController::class, 'show']);
        });
        Route::prefix('dispute-request')->group(function () {
            Route::get('/', [DisputeRequestController::class, 'index']);
            Route::post('/create-ticket/{disputeRequest}', [DisputeRequestController::class, 'createTicket']);
            Route::post('/judge/{disputeRequest}', [DisputeRequestController::class, 'judge']);
            Route::get('/show/{disputeRequest}', [DisputeRequestController::class, 'show']);
        });
        Route::prefix('customer')->group(function () {
            Route::get('/', [CustomerController::class, 'index'])->name('admin.user.customer');
            Route::get('/search', [CustomerController::class, 'search'])->name('admin.user.customer.search');
            Route::post('/store', [CustomerController::class, 'store'])->name('admin.user.customer.store');
            Route::middleware('is_customer')->group(function () {
                Route::get('/show/{customer}', [CustomerController::class, 'show'])->name('admin.user.customer.show');
                Route::patch('/activation/{customer}', [CustomerController::class, 'activation'])->name('admin.user.customer.activation');
                Route::put('/update/{customer}', [CustomerController::class, 'update'])->name('admin.user.customer.update');
                Route::delete('/delete/{customer}', [CustomerController::class, 'delete'])->name('admin.user.customer.delete');
                Route::get('/projects/{customer}', [CustomerController::class, 'getEmployerProjects'])->name('admin.user.customer.projects');
                Route::get('/proposals/{customer}', [CustomerController::class, 'getFreelancerPrposals'])->name('admin.user.customer.proposals');
            });
        });
        Route::prefix('notification')->group(function () {
            Route::get('/', [NotificationController::class, 'index']);
            Route::get('/show/{notification}', [NotificationController::class, 'show']);
            Route::delete('/delete/{notification}', [NotificationController::class, 'delete']);
        });
        Route::prefix('permission')->group(function () {
            Route::get('/', [PermissionController::class, 'index'])->name('admin.permission');
            Route::get('/show/{permission}', [PermissionController::class, 'show'])->name('admin.permission.show');
            Route::post('/store', [PermissionController::class, 'store'])->name('admin.permission.store');
            Route::patch('/update/{permission}', [PermissionController::class, 'update'])->name('admin.permission.update');
            Route::post('/sync-roles/{permission}', [PermissionController::class, 'syncPermissionToRoles'])->name('admin.permission.sync-roles');
            Route::delete('/delete/{permission}', [PermissionController::class, 'delete'])->name('admin.permission.delete');
        });
        Route::prefix('role')->group(function () {
            Route::get('/', [RoleController::class, 'index'])->name('admin.role');
            Route::get('/show/{role}', [RoleController::class, 'show'])->name('admin.role.show');
            Route::post('/store', [RoleController::class, 'store'])->name('admin.role.store');
            Route::patch('/update/{role}', [RoleController::class, 'update'])->name('admin.role.update');
            Route::post('/sync-permissions/{role}', [RoleController::class, 'syncPermissionsToRole'])->name('admin.role.sync-permissions');
            Route::delete('/delete/{role}', [RoleController::class, 'delete'])->name('admin.role.delete');
        });
        Route::prefix('withdrawal-request')->group(function () {
            Route::get('/', [WithdrawalController::class, 'index']);
            Route::get('/show/{withdrawal}', [WithdrawalController::class, 'show']);
            Route::post('/store', [WithdrawalController::class, 'addRequest']);
            Route::put('/pay/{withdrawal}', [WithdrawalController::class, 'changeRequestToPaid']);
            Route::patch('/reject/{withdrawal}', [WithdrawalController::class, 'rejectRequest']);
        });

    });
    Route::prefix('ticket')->group(function () {
        Route::get('/', [TicketController::class, 'index']);
        Route::get('/options', [TicketController::class, 'options']);
        Route::get('/show/{ticket}', [TicketController::class, 'show']);
        Route::get('/show-message/{ticketMessage}', [TicketController::class, 'showMessage']);
        Route::post('/reply/{ticketMessage}', [TicketController::class, 'replyTicketMessage']);
        Route::put('/update/{ticketMessage}', [TicketController::class, 'update']);
        Route::patch('/close/{ticket}', [TicketController::class, 'close']);
        Route::delete('/delete/{ticket}', [TicketController::class, 'delete']);
        Route::delete('/delete-file/{file}', [TicketController::class, 'deleteFile']);

        Route::prefix('department')->group(function () {
            Route::get('/', [TicketDepartmentController::class, 'index']);
            Route::post('/store', [TicketDepartmentController::class, 'store']);
            Route::get('/show/{ticketDepartment}', [TicketDepartmentController::class, 'show']);
            Route::put('/update/{ticketDepartment}', [TicketDepartmentController::class, 'update']);
            Route::patch('/status/{ticketDepartment}', [TicketDepartmentController::class, 'changeStatus']);
            Route::delete('/delete/{ticketDepartment}', [TicketDepartmentController::class, 'delete']);
        });
        Route::prefix('priority')->group(function () {
            Route::get('/', [TicketPriorityController::class, 'index']);
            Route::post('/store', [TicketPriorityController::class, 'store']);
            Route::get('/show/{ticketPriority}', [TicketPriorityController::class, 'show']);
            Route::put('/update/{ticketPriority}', [TicketPriorityController::class, 'update']);
            Route::patch('/status/{ticketPriority}', [TicketPriorityController::class, 'changeStatus']);
            Route::delete('/delete/{ticketPriority}', [TicketPriorityController::class, 'delete']);
        });
    });
});
Route::middleware(['auth:api'])->group(function () {
    Route::prefix('comment')->group(function () {
        Route::post('/reply/{comment}', [CustomerCommentController::class, 'reply']);
    });
    Route::prefix('dispute-request')->group(function () {
        Route::get('/', [CustomerDisputeRequestController::class, 'index']);
        Route::post('/store/{orderItem}', [CustomerDisputeRequestController::class, 'store']);
        Route::get('/show/{disputeRequest}', [CustomerDisputeRequestController::class, 'show']);
        Route::patch('/withdrawn/{disputeRequest}', [CustomerDisputeRequestController::class, 'withdrawn']);
    });
    Route::prefix('favorite')->group(function () {
        Route::get('/', [FavoriteController::class, 'index']);
    });
    Route::prefix('final-file')->group(function () {
        Route::put('/approve/{finalFile}', [FinalFileController::class, 'approveFileItem']);
        Route::put('/reject/{finalFile}', [FinalFileController::class, 'rejectFileItem']);
        Route::put('/revision/{finalFile}', [FinalFileController::class, 'revisionFileItem']);
        Route::get('/download/{file}', [FileController::class, 'download'])->name('file.download');


    });
    Route::prefix('message')->group(function () {
        Route::get('/{conversation}', [MessageController::class, 'index']);
        Route::post('/send/{conversation}', [MessageController::class, 'send']);
        Route::post('/set-final-file/{file}', [MessageController::class, 'setAsFinalFile'])->middleware('freelancer');
        Route::post('/reply/{message}', [MessageController::class, 'replyTo']);
        Route::delete('/delete/{message}', [MessageController::class, 'delete']);
        Route::delete('/delete-file/{file}', [MessageController::class, 'deleteFile']);
    });
    Route::prefix('notification')->group(function () {
        Route::get('/', [CustomerNotificationController::class, 'index']);
        Route::get('/show/{notification}', [CustomerNotificationController::class, 'show']);
        Route::delete('/delete/{notification}', [CustomerNotificationController::class, 'delete']);
    });
    Route::prefix('order')->group(function () {
        Route::get('/', [CustomerOrderController::class, 'index']);
        Route::post('/{order}/submit-comment', [OrderCommentController::class, 'store']);
        Route::get('/show/{order}', [CustomerOrderController::class, 'show']);
        Route::get('/order-items/{order}', [CustomerOrderController::class, 'getOrderItems']);
        Route::get('/final-files/{order}', [CustomerOrderController::class, 'getOrderFileFiles']);

        Route::post('/{order}/submit-comment', [OrderCommentController::class, 'store']);
    });

    Route::prefix('payment')->group(function () {
        Route::post('/', [CustomerPaymentController::class, 'store'])->middleware('account.deletion');
    });

    Route::prefix('post')->group(function () {
        Route::post('/{post}/submit-comment', [PostCommentController::class, 'store']);
    });

    Route::prefix('profile')->group(function () {

        Route::get(
            '/activity-logs',
            [ActivityLogController::class, 'index']
        );

        Route::prefix('/login-alert-settings')
            ->controller(UserLoginAlertSettingController::class)
            ->group(function () {
                Route::get('/', 'show');
                Route::patch('/', 'update');
            });

        Route::prefix('/notification-settings')
            ->controller(UserNotificationSettingController::class)
            ->group(function () {
                Route::get('/', 'show');
                Route::patch('/', 'update');
            });

        Route::prefix('/notification-category-settings')
            ->controller(UserNotificationCategorySettingController::class)
            ->group(function () {
                Route::get('/', 'show');
                Route::patch('/', 'update');
            });

        Route::prefix('/privacy-settings')
            ->controller(UserPrivacySettingController::class)
            ->group(function () {
                Route::get('/', 'show');
                Route::patch('/', 'update');
            });

        Route::get('/', [ProfileController::class, 'index']);
        Route::patch('/update', [ProfileController::class, 'updateBasicInfo']);
        Route::patch('/location', [ProfileController::class, 'changeLocation']);
        Route::patch('/change-locale', [LocaleController::class, 'update'])
            ->name('profile.locale.update');
        Route::post('/change-email', [ProfileController::class, 'requestEmailChange']);
        Route::patch('/about-me', [ProfileController::class, 'addAboutMe']);
        Route::patch('/change-password', [ProfileController::class, 'updatePassword']);
        Route::patch('/change-username', [ProfileController::class, 'changeUsername']);
        Route::patch('/change-mobile', [ProfileController::class, 'updateMobile']);
        Route::put('/confirm-mobile/{token}', [ProfileController::class, 'mobileConfirm']);
        Route::post(
            '/account-deletion-requests',
            [AccountDeletionController::class, 'store']
        )->middleware('throttle:account-deletion-request');

        Route::patch(
            '/account-deletion-requests/cancel',
            [AccountDeletionController::class, 'cancel']
        )->middleware('throttle:account-deletion-cancel');
    });

    Route::prefix('project')->group(function () {
        Route::get('/', [CustomerProjectController::class, 'index']);
        Route::get('/options', [CustomerProjectController::class, 'options']);
        Route::get('/show/{project}', [CustomerProjectController::class, 'show']);
        Route::get('/details/{project}', [CustomerProjectController::class, 'viewDetails']);
        Route::middleware('employer')->group(function () {
            Route::get('/user-projects', [CustomerProjectController::class, 'userProjects']);
            Route::post('/store', [CustomerProjectController::class, 'store'])->middleware('account.deletion');
            Route::patch('/toggle-full-time/{project}', [CustomerProjectController::class, 'toggleFulltime']);
            Route::patch('/update/{project}', [CustomerProjectController::class, 'update']);
            Route::delete('/delete/{project}', [CustomerProjectController::class, 'delete']);
            Route::delete(
                '/{project}/files/{file}',
                [CustomerProjectController::class, 'deleteFile']
            )->scopeBindings();
        });
        Route::middleware('freelancer')->group(function () {
            Route::post('/add-to-favorite/{project}', [CustomerProjectController::class, 'addToFavorite']);
            Route::delete('/delete-favorite/{project}', [CustomerProjectController::class, 'removeFromFavorite']);
        });
    });
    Route::prefix('proposal')->group(function () {
        Route::get('/show/{proposal}', [CustomerProposalController::class, 'show']);
        Route::middleware('employer')->group(function () {
            Route::get('/{project}', [CustomerProposalController::class, 'getProjectProposals']);
            Route::post('/add-to-favorite/{proposal}', [CustomerProposalController::class, 'addToFavorite']);
            Route::delete('/delete-favorite/{proposal}', [CustomerProposalController::class, 'removeFromFavorite']);
            Route::post('/approve/{proposal}', [CustomerProposalController::class, 'approve']);
        });
        Route::middleware('freelancer')->group(function () {
            Route::get('/', [CustomerProposalController::class, 'index']);
            Route::post('/store/{project}', [CustomerProposalController::class, 'store'])->middleware('account.deletion');
            Route::put('/update/{proposal}', [CustomerProposalController::class, 'update']);
            Route::patch('/withdraw/{proposal}', [CustomerProposalController::class, 'withdraw']);
        });
    });
    Route::prefix('ticket')->group(function () {
        Route::get('/', [CustomerTicketController::class, 'index']);
        Route::get('/options', [CustomerTicketController::class, 'options']);
        Route::post('/store', [CustomerTicketController::class, 'store']);
        Route::get('/show/{ticket}', [CustomerTicketController::class, 'show']);
        Route::get('/show-message/{ticketMessage}', [CustomerTicketController::class, 'showMessage']);
        Route::post('/reply/{ticketMessage}', [CustomerTicketController::class, 'replyTicketMessage']);
        Route::delete('/delete-file/{file}', [CustomerTicketController::class, 'deleteFile']);

    });
    Route::prefix('subscription')->middleware('freelancer')->group(function () {
        Route::get('/', [CustomerSubscriptionController::class, 'index']);
        Route::get('/active-plan', [CustomerSubscriptionController::class, 'activePlan']);
        Route::post('/purchase/{subscription}', [CustomerSubscriptionController::class, 'purchase'])->middleware('account.deletion');
        Route::get('/show/{subscription}', [CustomerSubscriptionController::class, 'show']);
    });
    Route::prefix('user-education')->group(function () {
        Route::get('/', [UserEducationController::class, 'index']);
        Route::get('/show/{userEducation}', [UserEducationController::class, 'show']);
        Route::middleware('freelancer')->group(function () {
            Route::post('/store', [UserEducationController::class, 'store']);
            Route::patch('/update/{userEducation}', [UserEducationController::class, 'update']);
            Route::delete('/delete/{userEducation}', [UserEducationController::class, 'delete']);
        });
    });
    Route::prefix('user-experience')->group(function () {
        Route::get('/', [UserExperienceController::class, 'index']);
        Route::get('/show/{workExperience}', [UserExperienceController::class, 'show']);
        Route::middleware('freelancer')->group(function () {
            Route::post('/store', [UserExperienceController::class, 'store']);
            Route::patch('/update/{workExperience}', [UserExperienceController::class, 'update']);
            Route::delete('/delete/{workExperience}', [UserExperienceController::class, 'delete']);
        });
    });
    Route::prefix('user-skill')->group(function () {
        Route::get('/', [UserSkillController::class, 'index']);
        Route::middleware('freelancer')->group(function () {
            Route::post('/sync', [UserSkillController::class, 'sync']);
        });
    });
    Route::prefix('user-portfolio')->group(function () {
        Route::get('/', [UserPortfolioController::class, 'index']);
        Route::get('/show/{portfolio}', [UserPortfolioController::class, 'show']);
        Route::middleware('freelancer')->group(function () {
            Route::post('/store', [UserPortfolioController::class, 'store']);
            Route::patch('/status/{portfolio}', [UserPortfolioController::class, 'changeStatus']);
            Route::put('/update/{portfolio}', [UserPortfolioController::class, 'update']);
            Route::delete('/delete/{portfolio}', [UserPortfolioController::class, 'delete']);
            Route::delete('/delete-file/{file}', [UserPortfolioController::class, 'deleteFile']);
        });
    });
    Route::prefix('user-rating')->group(function () {
        Route::get('/show/{user}', [UserRatingController::class, 'show']);
        Route::post('/store/{order}', [UserRatingController::class, 'addRate']);
    });
    Route::prefix('wallet')->group(function () {
        Route::get('/', [CustomerWalletController::class, 'showWallet']);
    });
    Route::prefix('wallet-transaction')->group(function () {
        Route::get('/', [CustomerWalletTransactionController::class, 'index']);
        Route::get('/show/{walletTransaction}', [CustomerWalletTransactionController::class, 'show']);
    });
    Route::prefix('withdrawal-request')->group(function () {
        Route::post('/add-request', [CustomerWithdrawalRequestController::class, 'addRequest'])->middleware('account.deletion');
    });

    Route::prefix('options')->group(function () {
        Route::get('/skills',[OptionsController::class,'skillOptions']);
        Route::get('/provinces',[OptionsController::class,'provincesOptions']);
        Route::get('/locations', [OptionsController::class, 'getLocationOptions']);
    });
});

Route::
    prefix('auth')->group(function () {
        Route::post('/register', [AuthController::class, 'register'])->name('register');
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login');
        Route::post('/refresh', [AuthController::class, 'refresh'])->middleware('csrf.refresh'); // use post method to more safety
        Route::post(
            '/two-factor/verify-login',
            [AuthController::class, 'verifyTwoFactorLogin']
        )->middleware('throttle:two-factor-login')
            ->name('auth.two-factor.verify-login');

        Route::prefix('/oauth')->group(function () {
            Route::post('/register', [OAuthController::class, 'register']);

            Route::post(
                '/web/exchange',
                [OAuthController::class, 'webExchange']
            )->middleware('throttle:10,1');

            Route::post(
                '/mobile/exchange',
                [OAuthController::class, 'exchange']
            )->middleware('throttle:10,1');
        });

        Route::prefix('oauth/{provider}')
            ->whereIn('provider', ['google', 'github', 'linkedin-openid'])
            ->controller(OAuthController::class)
            ->group(function () {
                Route::get('/redirect', 'redirect')
                    ->name('auth.oauth.redirect');

                Route::get('/callback', 'callback')
                    ->name('auth.oauth.callback');
            });

        Route::prefix('connected-accounts/{provider}')
            ->whereIn('provider', ['google', 'github', 'linkedin-openid'])
            ->controller(ConnectedAccountController::class)
            ->group(function () {
                Route::get('/callback', 'connectCallback')
                    ->name('auth.connected-accounts.callback');
            });

        Route::middleware(['auth:api'])->group(function () {

            Route::prefix('/connected-accounts/{provider}')
                ->whereIn('provider', ['google', 'github', 'linkedin-openid'])
                ->controller(ConnectedAccountController::class)
                ->group(function () {
                    Route::get('/redirect', 'connectRedirect')
                        ->name('auth.connected-accounts.redirect');
                });

            Route::prefix('/connected-accounts')
                ->controller(ConnectedAccountController::class)
                ->group(function () {
                    Route::get('/', 'index');
                    Route::delete('/{provider}', 'disconnect');
                });

            Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
            Route::get('/me', [AuthController::class, 'getMe'])->name('me');
            Route::get('/email/verify', [EmailVerificationController::class, 'checkVerificationStatus']);

            Route::prefix('/two-factor')
                ->controller(TwoFactorController::class)
                ->group(function () {
                    Route::post('/setup', 'startSetup');
                    Route::post('/confirm', 'confirmSetup');
                    Route::post('/disable', 'disable');
                    Route::post('/regenerate-recovery-codes', 'regenerateRecoveryCodes');
                });

            Route::prefix('/trusted-devices')
                ->controller(TrustedDeviceController::class)
                ->group(function () {
                    Route::get('/', 'index')->name('auth.trusted-devices.index');
                    Route::delete('/delete-all', 'destroyAll')->name('auth.trusted-devices.destroy-all');
                    Route::get('/show/{device}', 'show')->name('auth.trusted-devices.show');
                    Route::patch('/update/{device}', 'update')->name('auth.trusted-devices.update');
                    Route::delete('/delete/{device}', 'destroy')->name('auth.trusted-devices.destroy');
                });

            // Authentication Sessions
            Route::prefix('/sessions')->controller(AuthSessionController::class)->group(function () {
                Route::get('/', 'index');
                Route::delete('/others', 'destroyOthers');
                Route::delete('/{session}', 'destroy');
            });

        });
        Route::post('/email/verification-notification', [EmailVerificationController::class, 'resendVerificationEmail'])->middleware('throttle:6,1');
        Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verifyEmail'])->middleware('signed', 'throttle:6,1')->name('verification.verify');
        Route::get('/change-email/verify/{token}', [EmailVerificationController::class, 'verifyEmailChange'])->middleware('signed', 'throttle:6,1')->name('email-change.verify');
        Route::post('reset-password', [PasswordResetController::class, 'resetPassword'])->name('reset-password');
        Route::post('forgot-password', [PasswordResetController::class, 'forgotPassword'])->name('forgot-password');

    });

Route::get('/profile/{username}', [ProfileController::class, 'show']);


Route::post('/broadcasting/auth', function (Request $request) {
    return Broadcast::auth($request);
})->middleware(['auth:api']);

Route::any('/payment/callback', [CustomerPaymentController::class, 'verify'])->name('payment.callback');

// for test
Route::middleware('auth:api')->get('/protected-route', function () {
    return response()->json(['status' => true]);
});

Route::get('/redis-test', function () {
    // فقط اگر وجود نداشت، مقدار بذار
    if (!Cache::has('foo')) {
        Cache::put('foo', 'bar', 0.05); // 0.05 دقیقه ≈ 3 ثانیه
    }
    return Cache::get('foo');
});
