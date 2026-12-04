<?php

use App\Modules\Products\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

Route::middleware('web')->group(function (): void {
    Route::get('/products', [ProductController::class, 'index'])->name('products.index');

    // Phải đứng trước route {slug} — nếu không, "/products/category/..." sẽ
    // không bao giờ khớp vì "/products/{slug}" luôn nuốt mất trước.
    Route::get('/products/category/{slug}', [ProductController::class, 'category'])->name('products.category-show');
    Route::get('/products/{slug}', [ProductController::class, 'show'])->name('products.show');
});
