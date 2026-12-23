<?php

use App\Modules\Common\Controllers\API\ArtisanProfileController;
use App\Modules\Common\Controllers\API\AuthController;
use App\Modules\Common\Controllers\API\FavoriteController;
use App\Modules\Common\Controllers\API\HomeArtisanController;
use App\Modules\Common\Controllers\API\NotificationController;
use App\Modules\Common\Controllers\API\ParticulierProfileController;
use App\Modules\Common\Controllers\API\PortfolioController;
use App\Modules\Common\Controllers\API\QuoteTemplateController;
use App\Modules\Common\Controllers\API\SavedAddressController;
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
            Route::post('phone/confirm', [ArtisanProfileController::class, 'confirmPhone']);
            Route::get('categories', [ArtisanProfileController::class, 'categories']);
            Route::put('categories', [ArtisanProfileController::class, 'setCategories']);
            Route::post('portfolio', [PortfolioController::class, 'store']);
            Route::delete('portfolio/items/{id}', [PortfolioController::class, 'destroyItem']);
            Route::delete('portfolio/{id}', [PortfolioController::class, 'destroyProject']);
            Route::get('stats', [ArtisanProfileController::class, 'stats']);
            Route::get('quote-templates', [QuoteTemplateController::class, 'index']);
            Route::post('quote-templates', [QuoteTemplateController::class, 'store']);
            Route::delete('quote-templates/{id}', [QuoteTemplateController::class, 'destroy']);
        });

        Route::middleware('role:particulier')->prefix('profile/particulier')->group(function () {
            Route::get('/', [ParticulierProfileController::class, 'show']);
            Route::put('/', [ParticulierProfileController::class, 'update']);
        });

        Route::middleware('role:particulier')->group(function () {
            Route::get('favorites', [FavoriteController::class, 'index']);
            Route::post('favorites/{artisanId}/toggle', [FavoriteController::class, 'toggle']);

            Route::get('home-artisans', [HomeArtisanController::class, 'index']);
            Route::post('home-artisans', [HomeArtisanController::class, 'store']);
            Route::delete('home-artisans/{id}', [HomeArtisanController::class, 'destroy']);

            Route::get('saved-addresses', [SavedAddressController::class, 'index']);
            Route::post('saved-addresses', [SavedAddressController::class, 'store']);
            Route::put('saved-addresses/{id}', [SavedAddressController::class, 'update']);
            Route::delete('saved-addresses/{id}', [SavedAddressController::class, 'destroy']);
        });

        Route::get('notifications', [NotificationController::class, 'index']);
        Route::post('notifications/{id}/read', [NotificationController::class, 'markRead']);
    });
});
