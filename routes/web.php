<?php

use App\Http\Controllers\Admin\LetterRequestController as AdminLetterRequestController;
use App\Http\Controllers\Admin\LetterTypeController;
use App\Http\Controllers\Admin\ResidentController;
use App\Http\Controllers\Admin\RtRwSettingController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\Cron\ProcessQueueController;
use App\Http\Controllers\Cron\PruneTemporaryUploadsController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\LocalTemporaryUploadController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\VerificationController;
use App\Http\Controllers\Warga\LetterRequestController;
use App\Services\UploadStorage;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;

Route::get('/', LandingController::class)->name('home');

Route::get('/kebijakan-privasi', [LegalController::class, 'privacy'])
    ->name('privacy');

Route::get('/syarat-dan-ketentuan', [LegalController::class, 'terms'])
    ->name('terms');

Route::middleware('throttle:30,1')->group(function () {
    Route::get('/verifikasi/{verificationToken}', [VerificationController::class, 'show'])
        ->name('verification.show');
    Route::post('/verifikasi', [VerificationController::class, 'check'])
        ->name('verification.check');
});

if (UploadStorage::localMode()) {
    Route::put('/local-uploads/{token}', LocalTemporaryUploadController::class)
        ->middleware(['auth', 'active', 'warga_email_verified', 'role:warga', 'profile_verified', 'signed', 'throttle:30,1'])
        ->withoutMiddleware(PreventRequestForgery::class)
        ->name('local-uploads.store');
}

Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'active', 'warga_email_verified', 'performance'])
    ->name('dashboard');

Route::middleware(['auth', 'active', 'warga_email_verified'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markRead'])
        ->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])
        ->name('notifications.read-all');
});

// ===== ADMIN =====
Route::middleware(['auth', 'active', 'role:admin', 'performance'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('staff', [StaffController::class, 'index'])->name('staff.index');
        Route::get('staff/create', [StaffController::class, 'create'])->name('staff.create');
        Route::post('staff/promote', [StaffController::class, 'promote'])->name('staff.promote');
        Route::post('staff/invite', [StaffController::class, 'invite'])->name('staff.invite');
        Route::post('staff/{user}/invite', [StaffController::class, 'resendInvitation'])->name('staff.resend-invitation');
        Route::patch('staff/{user}/position', [StaffController::class, 'updatePosition'])->name('staff.position');
        Route::patch('staff/{user}/activate', [StaffController::class, 'activate'])->name('staff.activate');
        Route::patch('staff/{user}/deactivate', [StaffController::class, 'deactivate'])->name('staff.deactivate');
        Route::patch('staff/{user}/demote', [StaffController::class, 'demote'])->name('staff.demote');

        Route::get('warga', [ResidentController::class, 'index'])->name('warga.index');
        Route::get('warga/{user}', [ResidentController::class, 'show'])->name('warga.show');
        Route::get('warga/{user}/ktp', [ResidentController::class, 'ktp'])
            ->middleware('signed')
            ->name('warga.ktp');
        Route::patch('warga/{user}/verify', [ResidentController::class, 'verify'])->name('warga.verify');
        Route::patch('warga/{user}/reject', [ResidentController::class, 'reject'])->name('warga.reject');
        Route::patch('warga/{user}/request-correction', [ResidentController::class, 'requestCorrection'])
            ->name('warga.request-correction');

        Route::patch('letter-types/{letterType}/status', [LetterTypeController::class, 'toggleStatus'])
            ->name('letter-types.status');
        Route::resource('letter-types', LetterTypeController::class)->except('show');
        Route::get('settings', [RtRwSettingController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [RtRwSettingController::class, 'update'])->name('settings.update');

        Route::get('letter-requests/{letterRequest}/attachment/{attachmentKey?}', [AdminLetterRequestController::class, 'attachment'])
            ->name('letter-requests.attachment');

        Route::get('letter-requests/{letterRequest}/pdf/preview', [AdminLetterRequestController::class, 'preview'])
            ->name('letter-requests.pdf.preview');

        Route::get('letter-requests/{letterRequest}/pdf', [AdminLetterRequestController::class, 'pdf'])
            ->name('letter-requests.pdf');

        Route::resource('letter-requests', AdminLetterRequestController::class)
            ->only(['index', 'show']);

        Route::patch('letter-requests/{letterRequest}/status', [AdminLetterRequestController::class, 'updateStatus'])
            ->name('letter-requests.status');
        Route::patch('letter-requests/{letterRequest}/revoke', [AdminLetterRequestController::class, 'revoke'])
            ->name('letter-requests.revoke');
    });

// ===== WARGA =====
Route::middleware(['auth', 'active', 'warga_email_verified', 'role:warga', 'performance'])
    ->prefix('warga')
    ->name('warga.')
    ->group(function () {
        Route::post('letter-requests/upload-url', [LetterRequestController::class, 'uploadUrl'])
            ->middleware(['throttle:30,1', 'profile_verified'])
            ->name('letter-requests.upload-url');

        Route::get('letter-requests/{letterRequest}/attachment/{attachmentKey?}', [LetterRequestController::class, 'attachment'])
            ->name('letter-requests.attachment');

        Route::get('letter-requests/{letterRequest}/pdf/preview', [LetterRequestController::class, 'preview'])
            ->name('letter-requests.pdf.preview');

        Route::get('letter-requests/{letterRequest}/pdf', [LetterRequestController::class, 'pdf'])
            ->name('letter-requests.pdf');

        Route::get('letter-requests', [LetterRequestController::class, 'index'])
            ->name('letter-requests.index');
        Route::get('letter-requests/create', [LetterRequestController::class, 'create'])
            ->middleware('profile_verified')
            ->name('letter-requests.create');
        Route::post('letter-requests', [LetterRequestController::class, 'store'])
            ->middleware('profile_verified')
            ->name('letter-requests.store');
        Route::get('letter-requests/{letterRequest}', [LetterRequestController::class, 'show'])
            ->name('letter-requests.show');
        Route::get('letter-requests/{letterRequest}/edit', [LetterRequestController::class, 'edit'])
            ->middleware('profile_verified')
            ->name('letter-requests.edit');
        Route::match(['put', 'patch'], 'letter-requests/{letterRequest}', [LetterRequestController::class, 'update'])
            ->middleware('profile_verified')
            ->name('letter-requests.update');

        Route::patch('letter-requests/{letterRequest}/cancel', [LetterRequestController::class, 'cancel'])
            ->name('letter-requests.cancel');
    });

Route::get('/api/cron/prune-temporary-uploads', PruneTemporaryUploadsController::class)
    ->name('cron.prune-temporary-uploads');
Route::get('/api/cron/process-queue', ProcessQueueController::class)
    ->name('cron.process-queue');

require __DIR__.'/auth.php';
