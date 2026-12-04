<?php

namespace App\Modules\Products;

use App\Modules\Products\Actions\BuildProductJsonLd;
use App\Modules\Products\Database\Seeders\ProductsDemoSeeder;
use App\Modules\Products\Models\Product;
use App\Modules\Products\Models\ProductCategory;
use App\Modules\Products\Models\ProductImage;
use App\Modules\Products\Policies\ProductCategoryPolicy;
use App\Modules\Products\Policies\ProductImagePolicy;
use App\Modules\Products\Policies\ProductPolicy;
use App\Support\Modules\ModuleRegistry;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/**
 * Chỉ được đăng ký (bởi App\Providers\ModulesServiceProvider) khi
 * config('modules.products.enabled') = true — không cần tự kiểm tra lại cờ
 * này ở đây, vì provider này không tồn tại trong request khi module tắt.
 */
class ProductsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Database/Migrations');
        $this->loadViewsFrom(__DIR__.'/resources/views', 'products');
        $this->loadRoutesFrom(__DIR__.'/routes/web.php');

        Gate::policy(Product::class, ProductPolicy::class);
        Gate::policy(ProductCategory::class, ProductCategoryPolicy::class);
        Gate::policy(ProductImage::class, ProductImagePolicy::class);

        $registry = $this->app->make(ModuleRegistry::class);

        $registry->registerNavItem('products::nav-item');

        $registry->registerDemoSeeder(ProductsDemoSeeder::class);

        $registry->registerHomeSection('products::home-section', fn (): array => [
            'products' => Product::query()->published()->featured()->orderBy('sort_order')->take(6)->get(),
        ]);

        $registry->registerSitemapUrls(fn () => Product::query()->published()->get()
            ->map(fn (Product $product): array => [
                'loc' => route('products.show', $product->slug),
                'lastmod' => $product->updated_at,
            ])
            ->merge(ProductCategory::query()->published()->get()->map(fn (ProductCategory $category): array => [
                'loc' => route('products.category-show', $category->slug),
                'lastmod' => $category->updated_at,
            ])));

        $registry->registerThemeViewContract(function (): array {
            $category = ProductCategory::factory()->published()->create();
            $product = Product::factory()->published()->for($category, 'category')->create();

            return [
                'products/index.blade.php' => ['products::index', [
                    'categories' => collect([$category]),
                    'products' => Product::query()->published()->paginate(12),
                    'activeCategory' => '',
                    'sort' => 'newest',
                ]],
                'products/category.blade.php' => ['products::category', [
                    'category' => $category,
                    'products' => Product::query()->published()->paginate(12),
                    'sort' => 'newest',
                ]],
                'products/show.blade.php' => ['products::show', [
                    'product' => $product,
                    'relatedProducts' => collect(),
                    'productJsonLd' => app(BuildProductJsonLd::class)->handle($product),
                ]],
                'products/nav-item.blade.php' => ['products::nav-item', []],
                'products/home-section.blade.php' => ['products::home-section', ['products' => collect([$product])]],
                'products/components/product-card.blade.php' => ['products::components.product-card', ['product' => $product]],
            ];
        });
    }
}
