<?php

namespace App\Modules\Products\Database\Factories;

use App\Modules\Products\Models\Product;
use App\Modules\Products\Models\ProductImage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductImage>
 */
class ProductImageFactory extends Factory
{
    protected $model = ProductImage::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'image' => 'products/images/'.$this->faker->uuid().'.jpg',
            'caption' => $this->faker->sentence(),
        ];
    }
}
