<?php

namespace Tests\Feature;

use App\Modules\Products\Models\Product;
use App\Modules\Products\Models\ProductCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductModuleEnabledTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_shows_featured_products_section(): void
    {
        $product = Product::factory()->published()->featured()->create();

        $response = $this->get('/');

        $response->assertSee('Sản phẩm nổi bật');
        $response->assertSee($product->name);
    }

    public function test_home_page_hides_section_when_no_featured_products(): void
    {
        Product::factory()->published()->create(); // không featured

        $this->get('/')->assertDontSee('Sản phẩm nổi bật');
    }

    public function test_header_has_products_nav_link(): void
    {
        $this->get('/')->assertSee('Sản phẩm')->assertSee(route('products.index'), false);
    }

    public function test_sitemap_includes_published_product(): void
    {
        $product = Product::factory()->published()->create();

        $this->get('/sitemap.xml')->assertSee(route('products.show', $product->slug), false);
    }

    public function test_sitemap_excludes_draft_product(): void
    {
        $product = Product::factory()->create();

        $this->get('/sitemap.xml')->assertDontSee(route('products.show', $product->slug), false);
    }

    public function test_sitemap_excludes_draft_category(): void
    {
        $category = ProductCategory::factory()->create(); // mặc định Draft

        $this->get('/sitemap.xml')->assertDontSee(route('products.category-show', $category->slug), false);
    }
}
