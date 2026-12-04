<?php

namespace Tests\Unit;

use App\Modules\Products\Models\Product;
use Tests\TestCase;

class ProductPriceTest extends TestCase
{
    public function test_price_label_shows_lien_he_when_price_is_null(): void
    {
        $product = Product::factory()->make(['price' => null, 'sale_price' => null]);

        $this->assertSame('Liên hệ', $product->price_label);
    }

    public function test_price_label_formats_price_with_dong_symbol(): void
    {
        $product = Product::factory()->make(['price' => 1250000, 'sale_price' => null]);

        $this->assertSame('1.250.000₫', $product->price_label);
    }

    public function test_price_label_uses_sale_price_when_present(): void
    {
        $product = Product::factory()->make(['price' => 2000000, 'sale_price' => 900000]);

        $this->assertSame('900.000₫', $product->price_label);
    }

    public function test_discount_percent_is_null_without_a_sale_price(): void
    {
        $product = Product::factory()->make(['price' => 1000000, 'sale_price' => null]);

        $this->assertNull($product->discount_percent);
    }

    public function test_discount_percent_is_computed_from_price_and_sale_price(): void
    {
        $product = Product::factory()->make(['price' => 1000000, 'sale_price' => 900000]);

        $this->assertSame(10, $product->discount_percent);
    }

    public function test_effective_price_falls_back_to_price_without_a_sale_price(): void
    {
        $product = Product::factory()->make(['price' => 1000000, 'sale_price' => null]);

        $this->assertSame(1000000, $product->effective_price);
    }
}
