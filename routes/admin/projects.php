<?php

use App\Http\Controllers\Admin\ProjectController;
use App\Http\Controllers\Admin\ProjectFileController;
use App\Http\Controllers\Admin\ProjectIssueReportController;
use App\Http\Controllers\Admin\ProjectMaintenanceController;
use App\Http\Controllers\Admin\ProjectPaymentController;
use App\Http\Controllers\Admin\ProjectStepController;
use App\Http\Controllers\Admin\ProjectUpdateController;
use App\Http\Controllers\Admin\ReviewCommentController;
use App\Http\Controllers\Admin\ReviewController;
use Illuminate\Support\Facades\Route;

// 고객 프로젝트 관리 (/admin/projects)
Route::middleware(['auth', 'admin'])->group(function () {
    Route::resource('projects', ProjectController::class);

    Route::prefix('projects/{project}')->name('projects.')->scopeBindings()->group(function () {
        Route::put('steps', [ProjectStepController::class, 'update'])->name('steps.update');

        Route::post('updates', [ProjectUpdateController::class, 'store'])->name('updates.store');
        Route::delete('updates/{update}', [ProjectUpdateController::class, 'destroy'])->name('updates.destroy');

        Route::post('files', [ProjectFileController::class, 'store'])->name('files.store');
        Route::get('files/{file}', [ProjectFileController::class, 'download'])->name('files.download');
        Route::delete('files/{file}', [ProjectFileController::class, 'destroy'])->name('files.destroy');

        Route::post('payments', [ProjectPaymentController::class, 'store'])->name('payments.store');
        Route::put('payments/{payment}', [ProjectPaymentController::class, 'update'])->name('payments.update');
        Route::delete('payments/{payment}', [ProjectPaymentController::class, 'destroy'])->name('payments.destroy');

        Route::resource('reviews', ReviewController::class)->only(['create', 'store', 'edit', 'update', 'destroy']);
        Route::get('reviews/{review}/signature', [ReviewController::class, 'signature'])->name('reviews.signature');
        Route::put('reviews/{review}/comments/{comment}', [ReviewCommentController::class, 'update'])->name('reviews.comments.update');

        Route::put('issues/{issueReport}', [ProjectIssueReportController::class, 'update'])->name('issues.update');

        Route::put('maintenance/{maintenanceRequest}', [ProjectMaintenanceController::class, 'update'])->name('maintenance.update');
        Route::get('maintenance/{maintenanceRequest}/attachments/{attachment}', [ProjectMaintenanceController::class, 'attachment'])->name('maintenance.attachments.show');
    });
});
