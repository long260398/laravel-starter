<?php

namespace Tests\Feature;

use App\Modules\Products\Models\Product;
use App\Modules\Products\Models\ProductCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductDataPersistenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_disabling_the_module_at_runtime_does_not_delete_existing_data(): void
    {
        $category = ProductCategory::factory()->published()->create();
        $product = Product::factory()->published()->for($category, 'category')->create();

        config(['modules.products.enabled' => false]);

        $this->assertDatabaseHas('products', ['id' => $product->id]);
        $this->assertDatabaseHas('product_categories', ['id' => $category->id]);
        $this->assertNotNull(Product::query()->find($product->id));
    }
}
