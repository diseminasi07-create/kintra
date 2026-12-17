<?php

use App\Http\Controllers\Api\ActivityController;
use App\Http\Controllers\Api\AdminEvaluationController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ExternalIntegrationController;
use App\Http\Controllers\Api\MitraEvaluationController;
use App\Http\Middleware\ApiAuthMiddleware;
use App\Http\Middleware\IntegrationApiMiddleware;
use Illuminate\Support\Facades\Route;

// Public Authentication & Password Reset API
Route::post('/login', [AuthController::class, 'login']);
Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);

// Protected API Routes (Authenticated via Bearer Token)
Route::middleware(ApiAuthMiddleware::class)->group(function () {
    // Current User Profile
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/profile', [AuthController::class, 'updateProfile']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // General Activities Listing
    Route::get('/activities', [ActivityController::class, 'index']);

    // Mitra API Routes (PPL & PML)
    Route::prefix('mitra')->group(function () {
        Route::get('/dashboard', [MitraEvaluationController::class, 'dashboard']);
        Route::get('/evaluations/{activity}/{targetOfficer}/{evaluationType}', [MitraEvaluationController::class, 'getEvaluationDetail']);
        Route::post('/evaluations/{activity}/{targetOfficer}/{evaluationType}', [MitraEvaluationController::class, 'storeEvaluation']);
        Route::get('/my-scores', [MitraEvaluationController::class, 'myScores']);
    });

    // Admin / Organik BPS API Routes
    Route::prefix('admin')->group(function () {
        Route::get('/dashboard', [AdminEvaluationController::class, 'dashboard']);
        Route::get('/organik-staff', [AdminEvaluationController::class, 'organicStaff']);
        Route::get('/mitras/{activity}', [AdminEvaluationController::class, 'mitrasByActivity']);
        Route::get('/recap/{activity}', [AdminEvaluationController::class, 'recap']);
        Route::get('/evaluations/{activity}/{officer}', [AdminEvaluationController::class, 'getOrganikEvaluation']);
        Route::post('/evaluations/{activity}/{officer}', [AdminEvaluationController::class, 'storeOrganikEvaluation']);
    });
});

// External Web-to-Web Integration API (Authenticated via X-INTEGRATION-KEY)
Route::prefix('v1/external')->middleware(IntegrationApiMiddleware::class)->group(function () {
    Route::get('/health', [ExternalIntegrationController::class, 'health']);
    Route::get('/activities', [ExternalIntegrationController::class, 'activities']);
    Route::post('/activities', [ExternalIntegrationController::class, 'createActivity']);
    Route::post('/activities/{activity}/allocate', [ExternalIntegrationController::class, 'allocateOfficers']);
    Route::get('/officers', [ExternalIntegrationController::class, 'officers']);
    Route::get('/officers/{identifier}', [ExternalIntegrationController::class, 'officerDetail']);
    Route::get('/recap/{activity}', [ExternalIntegrationController::class, 'recap']);
    Route::get('/summary/{activity}', [ExternalIntegrationController::class, 'summary']);
});

