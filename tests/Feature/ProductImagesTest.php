<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Modules\Products\Actions\SyncProductImages;
use App\Modules\Products\Models\Product;
use App\Modules\Products\Models\ProductImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductImagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_syncing_images_registers_their_media_usage_in_submitted_order(): void
    {
        Storage::fake(config('media.disk'));

        $product = Product::factory()->create();
        $paths = [
            UploadedFile::fake()->image('a.jpg')->store('products/images', config('media.disk')),
            UploadedFile::fake()->image('b.jpg')->store('products/images', config('media.disk')),
        ];

        app(SyncProductImages::class)->handle($product, $paths);

        $this->assertSame($paths, $product->images()->orderBy('sort_order')->pluck('image')->all());

        foreach ($paths as $path) {
            $this->assertTrue(Media::query()->where('path', $path)->first()->isUsed());
        }
    }

    public function test_removing_an_image_deletes_its_row_and_releases_usage_but_keeps_the_file(): void
    {
        Storage::fake(config('media.disk'));

        $product = Product::factory()->create();
        $kept = UploadedFile::fake()->image('kept.jpg')->store('products/images', config('media.disk'));
        $removed = UploadedFile::fake()->image('removed.jpg')->store('products/images', config('media.disk'));

        app(SyncProductImages::class)->handle($product, [$kept, $removed]);
        $removedImage = ProductImage::query()->where('image', $removed)->first();

        app(SyncProductImages::class)->handle($product, [$kept]);

        $this->assertDatabaseMissing('product_images', ['id' => $removedImage->id]);
        $this->assertFalse(Media::query()->where('path', $removed)->first()->isUsed());
        Storage::disk(config('media.disk'))->assertExists($removed);
        Storage::disk(config('media.disk'))->assertExists($kept);
    }

    public function test_force_deleting_a_product_deletes_its_images_first_so_the_restrict_fk_never_blocks_it(): void
    {
        Storage::fake(config('media.disk'));

        $product = Product::factory()->create();
        $path = UploadedFile::fake()->image('a.jpg')->store('products/images', config('media.disk'));
        app(SyncProductImages::class)->handle($product, [$path]);

        $product->forceDelete();

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        $this->assertDatabaseMissing('product_images', ['product_id' => $product->id]);
    }
}
