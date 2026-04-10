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
            Route::get('/', [ProductController::class, 'status'])->name('durum');
            Route::get('durum', [ProductController::class, 'status'])->name('saglik');
            Route::get('urunler', [ProductController::class, 'index'])->name('urunler.index');
            Route::get('urunler/{product:slug}', [ProductController::class, 'show'])->name('urunler.show');
        });

        Route::prefix('yonetim')
            ->name('yonetim.')
            ->group(function (): void {
                Route::middleware('throttle:admin-auth')
                    ->group(function (): void {
                        Route::post('giris', [AdminAuthController::class, 'login'])->name('giris');

                        Route::middleware('api.token')->group(function (): void {
                            Route::get('ben', [AdminAuthController::class, 'me'])->name('ben');
                            Route::post('cikis', [AdminAuthController::class, 'logout'])->name('cikis');
                        });
                    });

                Route::middleware(['api.token', 'throttle:admin-api'])->group(function (): void {
                    Route::apiResource('urunler', AdminProductController::class)
                        ->parameters(['urunler' => 'product']);
                    Route::apiResource('urun-tipleri', AdminProductTypeController::class)
                        ->parameters(['urun-tipleri' => 'productType']);
                    Route::apiResource('alan-sablonlari', AdminFieldTemplateController::class)
                        ->parameters(['alan-sablonlari' => 'fieldTemplate']);
                    Route::get('varyasyon-gruplari', [AdminVariationGroupController::class, 'index'])->name('varyasyon-gruplari.index');
                    Route::post('varyasyon-gruplari', [AdminVariationGroupController::class, 'store'])->name('varyasyon-gruplari.store');
                    Route::put('varyasyon-gruplari/{variationGroup}', [AdminVariationGroupController::class, 'update'])->name('varyasyon-gruplari.update');
                    Route::delete('varyasyon-gruplari/{variationGroup}', [AdminVariationGroupController::class, 'destroy'])->name('varyasyon-gruplari.destroy');
                });

                Route::prefix('auth')
                    ->name('auth-eski.')
                    ->middleware('throttle:admin-auth')
                    ->group(function (): void {
                        Route::post('login', [AdminAuthController::class, 'login'])->name('login');

                        Route::middleware('api.token')->group(function (): void {
                            Route::get('me', [AdminAuthController::class, 'me'])->name('me');
                            Route::post('logout', [AdminAuthController::class, 'logout'])->name('logout');
                        });
                    });
            });
    });

Route::middleware('throttle:public-api')->group(function (): void {
    Route::get('urunler', [ProductController::class, 'index'])->name('api.urunler.index');
    Route::get('urunler/{product:slug}', [ProductController::class, 'show'])->name('api.urunler.show');
});
