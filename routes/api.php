<?php

use App\Http\Controllers\Api\AccountSettingController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BasicListController;
use App\Http\Controllers\Api\CelebrityController;
use App\Http\Controllers\Api\FaqController;
use App\Http\Controllers\Api\HomeController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\RequestController;
use App\Http\Controllers\Api\ServiceController;
use App\Http\Controllers\Api\SettingController;
use App\Http\Controllers\Api\SpecialOrderController;
use App\Http\Controllers\Api\StaticPageController;
use App\Http\Controllers\Api\TaskController;
use App\Http\Controllers\Api\TicketController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\WalletController;
use App\Http\Controllers\Api\WishListController;
use App\Http\Controllers\Api\WithdrawController;
use App\Http\Controllers\Api\WithdrawMethodController;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;


Route::middleware('localization')->group(function () {
    //auth
    Route::post('/register-step-one', [AuthController::class, 'registerStepOne']);
    Route::post('/verify-otp', [AuthController::class, 'verifyOtp']);
    Route::post('/Resend-otp', [AuthController::class, 'resendOtp']);
    Route::post('/register-step-two', [AuthController::class, 'registerStepTwo']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/forget_password', [AuthController::class, 'forgetPassword']);
    Route::post('/change_password', [AuthController::class, 'changePassword']);

    //general data
    Route::get('countries', [BasicListController::class, 'countries']);
    Route::get('cities/{country_id}', [BasicListController::class, 'cities']);
    Route::get('socials', [BasicListController::class, 'socials']);
    Route::get('ageRange', [BasicListController::class, 'ageRanges']);
    Route::get('services-names', [BasicListController::class, 'servicesNames']);
    Route::get('users', [BasicListController::class, 'allUsers']);
    Route::get('/site-socialMedia', [SettingController::class, 'socialWebsites']);

    //landing page
    Route::get('/landing-page', [HomeController::class, 'landingPage']);




    Route::middleware(['auth:sanctum', 'check.blocked'])->group(function () {

        Route::post('logout', [AuthController::class, 'logout']);

        //wallet
        Route::get('/wallet', [WalletController::class, 'index']);

        //add amount in wallet
        Route::post('/walletAmount', [BasicListController::class, 'walletAmount']);


        //home page
        Route::get('/user-wallet', [HomeController::class, 'userWallet']);
        Route::get('/latest-tasks', [HomeController::class, 'latestTasks']);
        Route::get('/tasks', [HomeController::class, 'getTasks']);
        Route::get('/topCelebrities', [HomeController::class, 'topCelebrities']);
        Route::get('/celebrities', [HomeController::class, 'getCelebrities']);
        Route::get('/show/profile/{uuid}', [HomeController::class, 'showProfile']);

        //wishList
        Route::get('/wishList', [WishListController::class, 'index']);
        Route::post('/wishList-toggle/{task_id}', [WishListController::class, 'toggleFavourite']);

        //tasks
        Route::post('/store-task', [TaskController::class, 'storeTask']);
        Route::get('/submitted-tasks', [TaskController::class, 'getSubmittedTasks']);
        Route::get('/submittedTask-details/{submittedTask_id}', [TaskController::class, 'SubmittedTaskDetails']);
        Route::post('/submit-task/{task_id}', [TaskController::class, 'submitTask']);
        Route::get('/task-details/{task_id}', [TaskController::class, 'taskDetails']);
        Route::get('/last-submitted-tasks', [TaskController::class, 'getLastSubmittedTasks']);

        //withdraw methods
        Route::get('withdraw-methods', [WithdrawMethodController::class, 'index']);
        Route::get('withdraw-balance-requests', [WithdrawMethodController::class, 'withdrawBalanceRequests']);

        //celebrity profile
        Route::apiResource('services', ServiceController::class)->except(['create', 'edit', 'update', 'index']);
        Route::post('update/services/{service}', [ServiceController::class, 'updateService']);
        Route::get('/celebrity/{user_uuid}/services', [ServiceController::class, 'allServices']);
        Route::get('/my-profile', [CelebrityController::class, 'MyProfile']);

        //account settings
        Route::post('/change-password', [AccountSettingController::class, 'changePassword']);
        Route::delete('/delete-account', [AccountSettingController::class, 'deleteAccount']);
        Route::post('/account-details', [AccountSettingController::class, 'accountDetails']);
        Route::post('/personal-details', [AccountSettingController::class, 'personalDetails']);
        Route::post('/social-links', [AccountSettingController::class, 'socialLinks']);


        //special orders
        Route::post('/store/order', [SpecialOrderController::class, 'createOrder']);
        Route::get('/my-orders', [SpecialOrderController::class, 'celebrityOrders']);
        Route::post('/accept/special-order/{specialOrder_id}', [SpecialOrderController::class, 'acceptSpecialOrder']);
        Route::post('/decline/special-order/{specialOrder_id}', [SpecialOrderController::class, 'declineSpecialOrder']);
        Route::post('/submit-order/{specialOrder_id}', [SpecialOrderController::class, 'submitSpecialOrder']);
        Route::get('/special-order/details/{specialOrder_id}', [SpecialOrderController::class, 'SpecialOrderDetails']);



        // my requests
        Route::get('/my-requests', [RequestController::class, 'index']);
        Route::get('/request/details/{type}/{id}', [RequestController::class, 'requestDetails']);
        Route::post('/flag-toggle/{type}/{submission_id}', [RequestController::class, 'toggleFlag']);
        Route::post('/cancel/request/{type}/{request_id}', [RequestController::class, 'cancelRequest']);

        //faqs
        Route::get('/faqs', [FaqController::class, 'index']);

        //tickets
        Route::get('/tickets', [TicketController::class, 'tickets']);
        Route::post('/create/ticket', [TicketController::class, 'createTicket']);
        Route::get('/show/ticket/{ticket_id}', [TicketController::class, 'show']);
        Route::post('/reply/{ticket_id}', [TicketController::class, 'reply']);
        Route::post('/close/ticket/{ticket_id}', [TicketController::class, 'closeTicket']);
        // notifications
        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::post('/notifications/{id}/mark-read', [NotificationController::class, 'markRead']);
        Route::get('/ticket-departments', [BasicListController::class, 'TicketDepartments']);



        //static pages

        Route::get('/static-pages', [StaticPageController::class, 'index']);
        Route::get('/static-pages/{slug}', [StaticPageController::class, 'show']);


        //system settings
        Route::get('/site-settings', [SettingController::class, 'settings']);


        //withdraw request
        Route::post('/store/withdraw', [WithdrawController::class, 'store']);
        Route::get('/withdraw-requests', [WithdrawController::class, 'index']);

        //payment routes (authenticated)
        Route::post('/wallet/charge', [PaymentController::class, 'chargeWallet']);
        Route::post('/wallet/confirm', [PaymentController::class, 'confirmPayment']);
        Route::get('/wallet/balance', [PaymentController::class, 'getWalletBalance']);


        Route::post('/process-payment', [PaymentController::class, 'processPaymentTask']);
        Route::post('/confirm-payment', [PaymentController::class, 'confirmPaymentTask']);
    });
});



Route::post('/run-artisan-command', function (Request $request) {
    $request->validate([
        'command' => 'required|string'
    ]);

    $command = $request->input('command');

    try {
        $exitCode = Artisan::call($command);
        return response()->json([
            'status' => 'success',
            'message' => "Command `php artisan {$command}` executed.",
            'output' => Artisan::output()
        ], 200);
    } catch (\Exception $e) {
        return response()->json([
            'status' => 'error',
            'message' => "Failed to execute command: {$e->getMessage()}"
        ], 500);
    }
})->name('run.artisan.command');
