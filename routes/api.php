<?php

use App\Http\Controllers\Api\V1\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Api\V1\Admin\FieldTemplateController as AdminFieldTemplateController;
use App\Http\Controllers\Api\V1\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Api\V1\Admin\ProductTypeController as AdminProductTypeController;
use App\Http\Controllers\Api\V1\Admin\VariationGroupController as AdminVariationGroupController;
use App\Http\Controllers\Api\V1\ProductController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')
    ->name('api.v1.')
    ->group(function (): void {
        Route::middleware('throttle:public-api')->group(function (): void {
            Route::get('/', [ProductController::class, 'status'])->name('status');
            Route::get('products', [ProductController::class, 'index'])->name('products.index');
            Route::get('products/{product:slug}', [ProductController::class, 'show'])->name('products.show');
        });

        Route::prefix('admin')
            ->name('admin.')
            ->group(function (): void {
                Route::prefix('auth')
                    ->name('auth.')
                    ->middleware('throttle:admin-auth')
                    ->group(function (): void {
                        Route::post('login', [AdminAuthController::class, 'login'])->name('login');

                        Route::middleware('api.token')->group(function (): void {
                            Route::get('me', [AdminAuthController::class, 'me'])->name('me');
                            Route::post('logout', [AdminAuthController::class, 'logout'])->name('logout');
                        });
                    });

                Route::middleware(['api.token', 'throttle:admin-api'])->group(function (): void {
                    Route::apiResource('products', AdminProductController::class);
                    Route::apiResource('product-types', AdminProductTypeController::class);
                    Route::apiResource('field-templates', AdminFieldTemplateController::class)
                        ->parameters(['field-templates' => 'fieldTemplate']);
                    Route::get('varyasyon-gruplari', [AdminVariationGroupController::class, 'index'])->name('variation-groups.index');
                    Route::post('varyasyon-gruplari', [AdminVariationGroupController::class, 'store'])->name('variation-groups.store');
                    Route::put('varyasyon-gruplari/{variationGroup}', [AdminVariationGroupController::class, 'update'])->name('variation-groups.update');
                    Route::delete('varyasyon-gruplari/{variationGroup}', [AdminVariationGroupController::class, 'destroy'])->name('variation-groups.destroy');
                });
            });
    });

Route::middleware('throttle:public-api')->group(function (): void {
    Route::get('products', [ProductController::class, 'index'])->name('api.products.index');
    Route::get('products/{product:slug}', [ProductController::class, 'show'])->name('api.products.show');
});
