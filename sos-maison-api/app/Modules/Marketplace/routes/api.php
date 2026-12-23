<?php

use App\Modules\Marketplace\Controllers\API\JobDescriptionController;
use App\Modules\Marketplace\Controllers\API\MessageController;
use App\Modules\Marketplace\Controllers\API\MissionAssignmentController;
use App\Modules\Marketplace\Controllers\API\MissionController;
use App\Modules\Marketplace\Controllers\API\MissionInterestController;
use App\Modules\Marketplace\Controllers\API\MissionInviteController;
use App\Modules\Marketplace\Controllers\API\QuoteController;
use App\Modules\Marketplace\Controllers\API\ReviewController;
use App\Modules\Marketplace\Controllers\API\SlotController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1')->middleware('auth:api')->group(function () {

    // Particulier
    Route::middleware(['role:particulier', 'review.gate'])->group(function () {
        Route::post('missions', [MissionController::class, 'store']);
    });

    Route::middleware('role:particulier')->group(function () {
        Route::get('slots/nearby', [SlotController::class, 'nearby']);
        Route::get('missions/describe', [JobDescriptionController::class, 'show']);
        Route::post('missions/describe', [JobDescriptionController::class, 'store'])->middleware('throttle:describe-job');
        Route::get('missions/mine', [MissionController::class, 'mine']);
        Route::post('missions/{mission}/cancel', [MissionController::class, 'cancel']);
        Route::post('missions/{mission}/quotes/{quote}/accept', [QuoteController::class, 'accept']);
        Route::post('missions/{mission}/open-to-all', [MissionInviteController::class, 'openToAll']);
        Route::post('missions/{mission}/end', [MissionController::class, 'end']);
        Route::post('missions/{mission}/confirm-amount', [MissionController::class, 'confirmAmount']);
    });

    // Artisan
    Route::middleware('role:artisan')->group(function () {
        Route::get('slots/mine', [SlotController::class, 'mine']);
        Route::post('slots', [SlotController::class, 'store']);
        Route::delete('slots/{id}', [SlotController::class, 'destroy']);
        Route::get('missions/open', [MissionController::class, 'open']);
        Route::get('quotes/mine', [QuoteController::class, 'mine']);
        Route::post('quotes/{quote}/withdraw', [QuoteController::class, 'withdraw']);
        Route::post('missions/{mission}/invite/decline', [MissionInviteController::class, 'decline']);
        Route::post('missions/{mission}/assignment/accept', [MissionAssignmentController::class, 'accept']);
        Route::post('missions/{mission}/assignment/decline', [MissionAssignmentController::class, 'decline']);
        Route::post('missions/{mission}/en-route', [MissionAssignmentController::class, 'enRoute']);
        Route::post('missions/{mission}/arrived', [MissionAssignmentController::class, 'arrived']);
        Route::post('missions/{mission}/start', [MissionAssignmentController::class, 'start']);
        Route::post('missions/{mission}/submit-amount', [MissionAssignmentController::class, 'submitAmount']);
    });

    Route::middleware(['role:artisan', 'review.gate'])->group(function () {
        Route::post('missions/{mission}/quotes', [QuoteController::class, 'store']);
        Route::post('missions/{mission}/interest', [MissionInterestController::class, 'store']);
    });

    // Shared
    Route::get('missions/price-guidance', [MissionController::class, 'priceGuidance']);
    Route::get('missions/{mission}', [MissionController::class, 'show']);
    Route::post('missions/{mission}/reviews', [ReviewController::class, 'store']);
    Route::get('missions/{mission}/reviews', [ReviewController::class, 'forMission']);
    Route::get('users/{userId}/reviews', [ReviewController::class, 'forUser']);
    Route::get('reviews/pending', [ReviewController::class, 'pending']);
    Route::get('chat/threads', [MessageController::class, 'callableThreads']);
    Route::get('missions/{mission}/messages', [MessageController::class, 'index']);
    Route::post('missions/{mission}/messages', [MessageController::class, 'store']);
    Route::post('missions/{mission}/messages/read', [MessageController::class, 'markRead']);
});
