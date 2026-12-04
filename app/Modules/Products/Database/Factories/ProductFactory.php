<?php

namespace App\Modules\Products\Database\Factories;

use App\Enums\PublishStatus;
use App\Modules\Products\Enums\StockStatus;
use App\Modules\Products\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = $this->faker->words(3, true);

        return [
            'name' => $name,
            'slug' => str($name)->slug(),
            'short_description' => $this->faker->sentence(),
            'content' => $this->faker->paragraphs(3, true),
            'price' => $this->faker->numberBetween(100_000, 5_000_000),
            'sale_price' => null,
            'stock_status' => StockStatus::Available,
            'specs' => [],
            'is_featured' => false,
            'status' => PublishStatus::Draft,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => PublishStatus::Published,
        ]);
    }

    public function featured(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_featured' => true,
        ]);
    }

    public function contactOnly(): static
    {
        return $this->state(fn (array $attributes): array => [
            'price' => null,
            'sale_price' => null,
            'stock_status' => StockStatus::ContactRequired,
        ]);
    }
}
