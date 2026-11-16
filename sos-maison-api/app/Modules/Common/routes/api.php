<?php

use App\Modules\Common\Controllers\API\ArtisanProfileController;
use App\Modules\Common\Controllers\API\AuthController;
use App\Modules\Common\Controllers\API\NotificationController;
use App\Modules\Common\Controllers\API\ParticulierProfileController;
use App\Modules\Common\Controllers\API\PortfolioController;
use App\Modules\Common\Controllers\API\ServiceCategoryController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1')->group(function () {
    Route::post('auth/register', [AuthController::class, 'register']);
    Route::post('auth/login', [AuthController::class, 'login']);

    Route::middleware('auth:api')->group(function () {
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::post('auth/refresh', [AuthController::class, 'refresh']);
        Route::get('auth/me', [AuthController::class, 'me']);
        Route::post('auth/switch-role', [AuthController::class, 'switchRole']);

        Route::get('service-categories', [ServiceCategoryController::class, 'index']);

        Route::get('artisans', [ArtisanProfileController::class, 'browse']);
        Route::get('artisans/{id}', [ArtisanProfileController::class, 'showPublic']);

        Route::middleware('role:artisan')->prefix('profile/artisan')->group(function () {
            Route::get('/', [ArtisanProfileController::class, 'show']);
            Route::put('/', [ArtisanProfileController::class, 'update']);
            Route::get('categories', [ArtisanProfileController::class, 'categories']);
            Route::put('categories', [ArtisanProfileController::class, 'setCategories']);
            Route::post('portfolio', [PortfolioController::class, 'store']);
            Route::delete('portfolio/items/{id}', [PortfolioController::class, 'destroyItem']);
            Route::delete('portfolio/{id}', [PortfolioController::class, 'destroyProject']);
        });

        Route::middleware('role:particulier')->prefix('profile/particulier')->group(function () {
            Route::get('/', [ParticulierProfileController::class, 'show']);
            Route::put('/', [ParticulierProfileController::class, 'update']);
        });

        Route::get('notifications', [NotificationController::class, 'index']);
        Route::post('notifications/{id}/read', [NotificationController::class, 'markRead']);
    });
});
