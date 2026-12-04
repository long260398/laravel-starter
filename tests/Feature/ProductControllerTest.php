<?php

namespace Tests\Feature;

use App\Modules\Products\Enums\StockStatus;
use App\Modules\Products\Models\Product;
use App\Modules\Products\Models\ProductCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_lists_published_products_and_excludes_draft(): void
    {
        $published = Product::factory()->published()->create();
        $draft = Product::factory()->create();

        $response = $this->get(route('products.index'));

        $response->assertOk()->assertSee($published->name)->assertDontSee($draft->name);
    }

    public function test_show_returns_404_for_draft_product(): void
    {
        $draft = Product::factory()->create();

        $this->get(route('products.show', $draft->slug))->assertStatus(404);
    }

    public function test_show_returns_404_for_trashed_product(): void
    {
        $product = Product::factory()->published()->create();
        $product->delete();

        $this->get(route('products.show', $product->slug))->assertStatus(404);
    }

    public function test_category_route_is_not_shadowed_by_the_slug_catch_all_route(): void
    {
        $category = ProductCategory::factory()->published()->create();
        $product = Product::factory()->published()->for($category, 'category')->create();

        $this->get(route('products.category-show', $category->slug))
            ->assertOk()
            ->assertSee($category->name);

        $this->get(route('products.show', $product->slug))
            ->assertOk()
            ->assertSee($product->name);
    }

    public function test_parent_category_page_aggregates_products_from_its_published_children(): void
    {
        $parent = ProductCategory::factory()->published()->create();
        $child = ProductCategory::factory()->published()->create(['parent_id' => $parent->id]);
        $inParent = Product::factory()->published()->for($parent, 'category')->create();
        $inChild = Product::factory()->published()->for($child, 'category')->create();

        $response = $this->get(route('products.category-show', $parent->slug));

        $response->assertSee($inParent->name)->assertSee($inChild->name);
    }

    public function test_parent_category_page_only_aggregates_published_children_not_draft_or_trashed(): void
    {
        $parent = ProductCategory::factory()->published()->create();
        $publishedChild = ProductCategory::factory()->published()->create(['parent_id' => $parent->id]);
        $draftChild = ProductCategory::factory()->create(['parent_id' => $parent->id]); // mặc định Draft
        $trashedChild = ProductCategory::factory()->published()->create(['parent_id' => $parent->id]);
        $trashedChild->delete();

        $inPublishedChild = Product::factory()->published()->for($publishedChild, 'category')->create();
        $inDraftChild = Product::factory()->published()->for($draftChild, 'category')->create();
        $inTrashedChild = Product::factory()->published()->for($trashedChild, 'category')->create();

        $response = $this->get(route('products.category-show', $parent->slug));

        $response->assertSee($inPublishedChild->name);
        $response->assertDontSee($inDraftChild->name);
        $response->assertDontSee($inTrashedChild->name);
    }

    public function test_child_category_page_only_shows_its_own_products(): void
    {
        $parent = ProductCategory::factory()->published()->create();
        $child = ProductCategory::factory()->published()->create(['parent_id' => $parent->id]);
        $inParent = Product::factory()->published()->for($parent, 'category')->create();
        $inChild = Product::factory()->published()->for($child, 'category')->create();

        $response = $this->get(route('products.category-show', $child->slug));

        $response->assertSee($inChild->name)->assertDontSee($inParent->name);
    }

    public function test_price_ascending_sort_uses_effective_price_and_puts_contact_only_last(): void
    {
        $expensive = Product::factory()->published()->create(['price' => 2_000_000, 'sale_price' => 900_000]); // hiệu quả 900k
        $cheap = Product::factory()->published()->create(['price' => 1_000_000, 'sale_price' => null]);
        $contactOnly = Product::factory()->published()->contactOnly()->create();

        $response = $this->get(route('products.index', ['sort' => 'price_asc']));

        $content = $response->getContent();
        $posExpensive = strpos($content, $expensive->name);
        $posCheap = strpos($content, $cheap->name);
        $posContact = strpos($content, $contactOnly->name);

        $this->assertNotFalse($posExpensive);
        $this->assertNotFalse($posCheap);
        $this->assertNotFalse($posContact);
        $this->assertLessThan($posCheap, $posExpensive, 'Sản phẩm KM 900k phải đứng trước sản phẩm 1.000.000đ khi sắp giá tăng dần.');
        $this->assertLessThan($posContact, $posCheap, 'Sản phẩm "Liên hệ" phải luôn xếp cuối.');
    }

    public function test_unknown_sort_value_silently_falls_back_to_newest(): void
    {
        $response = $this->get(route('products.index', ['sort' => 'not-a-real-sort']));

        $response->assertOk();
    }

    public function test_json_ld_includes_offers_when_price_and_stock_status_allow_it(): void
    {
        $product = Product::factory()->published()->create(['price' => 500_000, 'stock_status' => StockStatus::Available]);

        $this->get(route('products.show', $product->slug))
            ->assertSee('"@type":"Offer"', false)
            ->assertSee('"priceCurrency":"VND"', false)
            ->assertSee('InStock', false);
    }

    public function test_json_ld_omits_offers_when_price_is_null(): void
    {
        $product = Product::factory()->published()->contactOnly()->create();

        $this->get(route('products.show', $product->slug))
            ->assertDontSee('"@type":"Offer"', false);
    }

    public function test_json_ld_omits_offers_when_stock_status_is_contact_required_even_with_a_price(): void
    {
        $product = Product::factory()->published()->create(['price' => 500_000, 'stock_status' => StockStatus::ContactRequired]);

        $this->get(route('products.show', $product->slug))
            ->assertDontSee('"@type":"Offer"', false);
    }

    public function test_draft_category_page_returns_404(): void
    {
        $draftCategory = ProductCategory::factory()->create(); // mặc định Draft

        $this->get(route('products.category-show', $draftCategory->slug))->assertStatus(404);
    }

    public function test_product_in_draft_category_shows_as_uncategorized_and_is_excluded_from_related_products(): void
    {
        $draftCategory = ProductCategory::factory()->create();
        $product = Product::factory()->published()->for($draftCategory, 'category')->create();
        $otherProductSameDraftCategory = Product::factory()->published()->for($draftCategory, 'category')->create();

        $response = $this->get(route('products.show', $product->slug));

        $response->assertOk();
        $response->assertDontSee($draftCategory->name);
        $response->assertDontSee($otherProductSameDraftCategory->name);
        $this->assertNull($product->display_category);
    }

    public function test_child_category_with_a_draft_parent_is_treated_as_root_in_the_category_filter(): void
    {
        $draftParent = ProductCategory::factory()->create(); // Draft
        $child = ProductCategory::factory()->published()->create(['parent_id' => $draftParent->id]);
        Product::factory()->published()->for($child, 'category')->create();

        $this->get(route('products.index'))->assertSee($child->name);

        // Danh mục cha nháp vẫn không truy cập được trực tiếp.
        $this->get(route('products.category-show', $draftParent->slug))->assertStatus(404);
    }
}
