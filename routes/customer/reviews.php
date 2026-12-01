<?php

use App\Http\Controllers\Customer\ChecklistController;
use App\Http\Controllers\Customer\CommentController;
use App\Http\Controllers\Customer\IssueReportController;
use App\Http\Controllers\Customer\MaintenanceController;
use App\Http\Controllers\Customer\ReviewController;
use App\Http\Controllers\Customer\ReviewDecisionController;
use App\Http\Controllers\Customer\ReviewSignatureController;
use Illuminate\Support\Facades\Route;

// 고객 확인 화면: A 문서 확인 · B 화면 리뷰 · C 최종 검수 · D 유지보수 (/my/projects/{project}/…)
// 남의 프로젝트·다른 프로젝트의 확인 요청은 404 (scopeBindings + 컨트롤러 소유자 확인)
Route::middleware(['auth', 'customer'])
    ->prefix('my/projects/{project}')
    ->name('customer.')
    ->scopeBindings()
    ->group(function () {
        Route::get('reviews/{review}', [ReviewController::class, 'show'])->middleware('track-visit')->name('reviews.show');
        Route::post('reviews/{review}/decision', [ReviewDecisionController::class, 'store'])->name('reviews.decision');
        Route::post('reviews/{review}/signature', [ReviewSignatureController::class, 'store'])->name('reviews.signature');

        Route::post('reviews/{review}/comments', [CommentController::class, 'store'])->name('reviews.comments.store');
        Route::patch('reviews/{review}/comments/{comment}', [CommentController::class, 'update'])->name('reviews.comments.update');
        Route::delete('reviews/{review}/comments/{comment}', [CommentController::class, 'destroy'])->name('reviews.comments.destroy');

        Route::patch('reviews/{review}/checklist/{checklistItem}', [ChecklistController::class, 'update'])->name('reviews.checklist.update');
        Route::post('reviews/{review}/issues', [IssueReportController::class, 'store'])->name('reviews.issues.store');

        Route::get('maintenance', [MaintenanceController::class, 'index'])->middleware('track-visit')->name('maintenance.index');
        Route::post('maintenance', [MaintenanceController::class, 'store'])->name('maintenance.store');
    });
