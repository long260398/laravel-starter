<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\WithTemporaryEnv;
use Tests\TestCase;

/**
 * Module Products bị tắt chỉ cho riêng test class này. phpunit.xml đặt
 * MODULE_PRODUCTS=true làm mặc định cho cả suite — ở đây phải set env TRƯỚC
 * khi gọi parent::setUp() để bootstrap/app.php đọc đúng giá trị khi boot app
 * riêng cho từng test (xem ServiceModuleDisabledTest).
 */
class ProductModuleDisabledTest extends TestCase
{
    use RefreshDatabase, WithTemporaryEnv;

    protected function setUp(): void
    {
        $this->setTemporaryEnv(['MODULE_PRODUCTS' => 'false']);

        parent::setUp();
    }

    public function test_products_route_is_404_when_module_disabled(): void
    {
        $this->get('/products')->assertStatus(404);
    }

    public function test_admin_products_route_is_404_when_module_disabled(): void
    {
        $this->get('/admin/products')->assertStatus(404);
    }

    public function test_admin_product_categories_route_is_404_when_module_disabled(): void
    {
        $this->get('/admin/product-categories')->assertStatus(404);
    }

    public function test_home_page_has_no_products_section_when_module_disabled(): void
    {
        $this->get('/')->assertDontSee('Sản phẩm nổi bật');
    }

    public function test_header_has_no_products_nav_link_when_module_disabled(): void
    {
        $this->get('/')->assertDontSee('Sản phẩm');
    }

    public function test_sitemap_has_no_product_urls_when_module_disabled(): void
    {
        $this->get('/sitemap.xml')->assertDontSee('/products/', false);
    }
}
