<?php

use App\Filament\Resources\TicketResource\Pages\TicketDetails;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\LogController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Mail;

// Health check endpoint
Route::get('/health', [HealthController::class, 'health'])->name('health');

// SMTP test endpoint
Route::get('/health/test-smtp', function() {
    try {
        $testOtp = random_int(100000, 999999);
        $testName = 'Test User';
        Mail::to('m.karem456@gmail.com')->send(new \App\Mail\SendOtpMail($testOtp, $testName));
        return response()->json([
            'success' => true,
            'message' => 'Test OTP email sent successfully.',
            'otp' => $testOtp,
            'name' => $testName
        ]);
    } catch (\Exception $e) {
        return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
    }
})->name('health.test.smtp');

Route::get('/admin/lang/{lang}', function ($lang) {
    session(['locale' => $lang]); // Store selected language in session
    app()->setLocale($lang); // Change application locale
    return redirect()->back(); // Refresh the page
})->name('lang.switch');

// Log Viewer Routes
Route::get('/logs', [LogController::class, 'index'])
    ->name('logs.index');
Route::get('/api/logs/dates', [LogController::class, 'listDates'])
    ->name('api.logs.dates');
Route::get('/api/logs/content/{date?}', [LogController::class, 'getLogs'])
    ->name('api.logs.content');
Route::get('/logs/download/{date?}', [LogController::class, 'downloadLog'])
    ->name('logs.download');

Route::get('/', function () {
    return redirect('/admin');
});




