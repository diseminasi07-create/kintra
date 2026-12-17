<?php

use App\Http\Controllers\Admin\ActivityController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\Kepka2027Controller;
use App\Http\Controllers\Admin\OfficerController;
use App\Http\Controllers\Admin\OrganicStaffController;
use App\Http\Controllers\Admin\OrganikEvaluationController;
use App\Http\Controllers\Admin\RecapController;
use App\Http\Controllers\Admin\TeamController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Mitra\MitraDashboardController;
use App\Http\Controllers\Mitra\MitraEvaluationController;
use App\Http\Middleware\AdminMiddleware;
use App\Http\Middleware\MitraMiddleware;
use Illuminate\Support\Facades\Route;

// Redirect root to login or dashboard
Route::get('/', function () {
    if (auth()->check()) {
        return auth()->user()->isAdmin() ? redirect()->route('admin.dashboard') : redirect()->route('mitra.dashboard');
    }
    return redirect()->route('login');
});

// Mobile & Android Application Preview & APK Download
Route::get('/kintra-mobile.apk', function () {
    $apkPath = public_path('kintra-mobile.apk');
    if (file_exists($apkPath)) {
        return response()->download($apkPath, 'kintra-mobile.apk', [
            'Content-Type' => 'application/vnd.android.package-archive',
        ]);
    }
    $rootApkPath = base_path('kintra-mobile.apk');
    if (file_exists($rootApkPath)) {
        return response()->download($rootApkPath, 'kintra-mobile.apk', [
            'Content-Type' => 'application/vnd.android.package-archive',
        ]);
    }
    abort(404, 'File APK belum di-upload');
})->name('apk.download');

Route::get('/mobile', function () {
    return view('mobile.app');
})->name('mobile.app');
Route::get('/android', function () {
    return view('mobile.app');
})->name('android.app');

// Authentication Routes
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
Route::post('/forgot-password', [AuthController::class, 'handleForgotPassword'])->name('password.update');

// Authenticated User Routes (Profile)
Route::middleware('auth')->group(function () {
    Route::get('/profile', [AuthController::class, 'profile'])->name('profile');
    Route::post('/profile', [AuthController::class, 'updateProfile'])->name('profile.update');
});

// Admin / Organik BPS / Viewer Routes
Route::prefix('admin')->name('admin.')->middleware(['auth', AdminMiddleware::class])->group(function () {
    // Viewer-accessible (Read-only & Export/Print)
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('recap', [RecapController::class, 'index'])->name('recap.index');
    Route::get('recap/{activity}/{officer}/detail', [RecapController::class, 'detail'])->name('recap.detail');
    Route::get('recap/{activity}/export-xlsx', [RecapController::class, 'exportXlsx'])->name('recap.export');
    Route::get('recap/{activity}/print', [RecapController::class, 'printView'])->name('recap.print');
    Route::get('kepka-2027', [Kepka2027Controller::class, 'index'])->name('kepka2027.index');
    Route::get('kepka-2027/data', [Kepka2027Controller::class, 'data'])->name('kepka2027.data');
    Route::get('kepka-2027/export', [Kepka2027Controller::class, 'export'])->name('kepka2027.export');
    Route::get('kepka-2027/template', [Kepka2027Controller::class, 'downloadTemplate'])->name('kepka2027.template');
    Route::get('kepka-2027/export-not-found', [Kepka2027Controller::class, 'exportNotFound'])->name('kepka2027.export-not-found');
    Route::get('kepka-2027/{officer}/objections', [Kepka2027Controller::class, 'objections'])->name('kepka2027.objections.index');

    // Operational Routes (Admin & Pengawas/Organik BPS)
    Route::middleware(AdminMiddleware::class . ':operational')->group(function () {
        // Officers (Mitra) Management
        Route::get('officers/template', [OfficerController::class, 'downloadTemplate'])->name('officers.template');
        Route::get('officers/export', [OfficerController::class, 'export'])->name('officers.export');
        Route::post('officers/import', [OfficerController::class, 'import'])->name('officers.import');
        Route::post('officers/{officer}/reset-password', [OfficerController::class, 'resetPassword'])->name('officers.reset-password');
        Route::post('officers/{officer}/toggle-blacklist', [OfficerController::class, 'toggleBlacklist'])->name('officers.toggle-blacklist');
        Route::resource('officers', OfficerController::class)->except(['show']);

        // Team & Role Assignments Management
        Route::get('teams', [TeamController::class, 'index'])->name('teams.index');
        Route::post('teams', [TeamController::class, 'store'])->name('teams.store');
        Route::post('teams/{activity}/processing', [TeamController::class, 'syncProcessingOfficers'])->name('teams.processing.sync');
        Route::put('teams/{team}', [TeamController::class, 'update'])->name('teams.update');
        Route::delete('teams/{team}', [TeamController::class, 'destroy'])->name('teams.destroy');
        Route::get('teams/template', [TeamController::class, 'downloadTemplate'])->name('teams.template');
        Route::post('teams/import', [TeamController::class, 'import'])->name('teams.import');
        Route::post('teams/{team}/members', [TeamController::class, 'addMember'])->name('teams.members.store');
        Route::delete('teams/members/{member}', [TeamController::class, 'removeMember'])->name('teams.members.destroy');

        // Organik Evaluation / Recommendation & Flag Form
        Route::get('evaluations', [OrganikEvaluationController::class, 'index'])->name('evaluations.index');
        Route::get('evaluations/{activity}/export-xlsx', [OrganikEvaluationController::class, 'exportXlsx'])->name('evaluations.export');
        Route::get('evaluations/{activity}/{officer}/create', [OrganikEvaluationController::class, 'create'])->name('evaluations.create');
        Route::post('evaluations/{activity}/{officer}', [OrganikEvaluationController::class, 'store'])->name('evaluations.store');

        // Finalize Draft Evaluations
        Route::post('recap/{activity}/{officer}/finalize', [RecapController::class, 'finalizeOfficer'])->name('recap.finalize');
        Route::post('kepka-2027/quota', [Kepka2027Controller::class, 'updateQuota'])->name('kepka2027.quota');
        Route::post('kepka-2027/import', [Kepka2027Controller::class, 'importTemplate'])->name('kepka2027.import');
        Route::post('kepka-2027/{officer}', [Kepka2027Controller::class, 'store'])->name('kepka2027.store');
        Route::post('kepka-2027/{officer}/objections', [Kepka2027Controller::class, 'storeObjection'])->name('kepka2027.objections.store');
    });

    // Strict Admin Routes (Administrator BPS Only)
    Route::middleware(AdminMiddleware::class . ':strict_admin')->group(function () {
        // Activities Management
        Route::resource('activities', ActivityController::class)->except(['show']);
        Route::post('activities/{activity}/toggle', [ActivityController::class, 'toggleStatus'])->name('activities.toggle');
        Route::post('activities/{activity}/toggle-scores', [ActivityController::class, 'toggleScoreVisibility'])->name('activities.toggle-scores');

        // Organic Staff (Pegawai Organik BPS & Viewer) Management
        Route::get('organiks/template', [OrganicStaffController::class, 'downloadTemplate'])->name('organiks.template');
        Route::get('organiks/export', [OrganicStaffController::class, 'export'])->name('organiks.export');
        Route::post('organiks/import', [OrganicStaffController::class, 'import'])->name('organiks.import');
        Route::post('organiks/{organik}/reset-password', [OrganicStaffController::class, 'resetPassword'])->name('organiks.reset-password');
        Route::resource('organiks', OrganicStaffController::class)->except(['show']);

        // Unlock Finalized Evaluations & Audit Log
        Route::post('recap/{activity}/{officer}/unlock', [RecapController::class, 'unlockOfficer'])->name('recap.unlock');
        Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
    });
});

// Mitra (PPL & PML) Routes
Route::prefix('mitra')->name('mitra.')->middleware(['auth', MitraMiddleware::class])->group(function () {
    Route::get('/dashboard', [MitraDashboardController::class, 'index'])->name('dashboard');
    Route::get('/evaluations/{activity}/{targetOfficer}/{evaluationType}', [MitraEvaluationController::class, 'create'])->name('evaluations.create');
    Route::post('/evaluations/{activity}/{targetOfficer}/{evaluationType}', [MitraEvaluationController::class, 'store'])->name('evaluations.store');
    Route::get('/my-scores', [MitraEvaluationController::class, 'myScores'])->name('my-scores');
});

