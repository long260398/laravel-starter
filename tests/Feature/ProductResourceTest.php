<?php

namespace Tests\Feature;

use App\Enums\PublishStatus;
use App\Models\User;
use App\Modules\Products\Enums\StockStatus;
use App\Modules\Products\Filament\Resources\Products\Pages\CreateProduct;
use App\Modules\Products\Filament\Resources\Products\Pages\EditProduct;
use App\Modules\Products\Filament\Resources\Products\Pages\ListProducts;
use App\Modules\Products\Models\Product;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class ProductResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_products(): void
    {
        $this->get('/admin/products')->assertRedirect('/admin/login');
    }

    public function test_can_list_products(): void
    {
        $this->actingAs(User::factory()->create());

        $products = Product::factory()->count(3)->create();

        Livewire::test(ListProducts::class)
            ->assertOk()
            ->assertCanSeeTableRecords($products);
    }

    public function test_can_create_product_with_slug_generated_from_name(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(CreateProduct::class)
            ->fillForm([
                'name' => 'Nồi cơm điện 1.8L',
                'content' => '<p>Mô tả</p>',
                'stock_status' => StockStatus::Available,
                'status' => PublishStatus::Draft,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $product = Product::query()->where('name', 'Nồi cơm điện 1.8L')->first();

        $this->assertNotNull($product);
        $this->assertSame(Str::slug('Nồi cơm điện 1.8L'), $product->slug);
    }

    public function test_slug_cannot_be_category(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(CreateProduct::class)
            ->fillForm([
                'name' => 'Sản phẩm bất kỳ',
                'slug' => 'category',
                'content' => '<p>Mô tả</p>',
                'stock_status' => StockStatus::Available,
                'status' => PublishStatus::Draft,
            ])
            ->call('create')
            ->assertHasFormErrors(['slug']);
    }

    public function test_slug_conflicting_with_a_trashed_product_shows_a_distinct_message(): void
    {
        $this->actingAs(User::factory()->create());

        $trashed = Product::factory()->create(['slug' => 'noi-com-dien']);
        $trashed->delete();

        $component = Livewire::test(CreateProduct::class)
            ->fillForm([
                'name' => 'Khác',
                'slug' => 'noi-com-dien',
                'content' => '<p>Mô tả</p>',
                'stock_status' => StockStatus::Available,
                'status' => PublishStatus::Draft,
            ])
            ->call('create');

        $component->assertHasFormErrors(['slug']);
        $this->assertStringContainsString('thùng rác', $component->errors()->first('data.slug'));
    }

    public function test_sale_price_must_be_lower_than_price(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(CreateProduct::class)
            ->fillForm([
                'name' => 'Sản phẩm KM sai',
                'content' => '<p>Mô tả</p>',
                'price' => '1.000.000',
                'sale_price' => '1.200.000',
                'stock_status' => StockStatus::Available,
                'status' => PublishStatus::Draft,
            ])
            ->call('create')
            ->assertHasFormErrors(['sale_price']);
    }

    public function test_sale_price_without_a_price_is_rejected(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(CreateProduct::class)
            ->fillForm([
                'name' => 'Sản phẩm liên hệ nhưng có KM',
                'content' => '<p>Mô tả</p>',
                'sale_price' => '500.000',
                'stock_status' => StockStatus::ContactRequired,
                'status' => PublishStatus::Draft,
            ])
            ->call('create')
            ->assertHasFormErrors(['sale_price']);
    }

    public function test_price_mask_strips_thousand_separators_before_saving(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(CreateProduct::class)
            ->fillForm([
                'name' => 'Sản phẩm có giá',
                'content' => '<p>Mô tả</p>',
                'price' => '1.250.000',
                'stock_status' => StockStatus::Available,
                'status' => PublishStatus::Draft,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $product = Product::query()->where('name', 'Sản phẩm có giá')->first();

        $this->assertSame(1250000, $product->price);
    }

    public function test_sku_must_be_unique(): void
    {
        $this->actingAs(User::factory()->create());

        Product::factory()->create(['sku' => 'SKU-001']);

        Livewire::test(CreateProduct::class)
            ->fillForm([
                'name' => 'Sản phẩm khác',
                'sku' => 'SKU-001',
                'content' => '<p>Mô tả</p>',
                'stock_status' => StockStatus::Available,
                'status' => PublishStatus::Draft,
            ])
            ->call('create')
            ->assertHasFormErrors(['sku']);
    }

    public function test_can_update_product(): void
    {
        $this->actingAs(User::factory()->create());

        $product = Product::factory()->create();

        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->fillForm(['name' => 'Tên đã sửa'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('products', ['id' => $product->id, 'name' => 'Tên đã sửa']);
    }

    public function test_can_soft_delete_restore_and_force_delete_product(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $product = Product::factory()->create();

        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->callAction(DeleteAction::class);
        $this->assertSoftDeleted('products', ['id' => $product->id]);

        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->callAction(RestoreAction::class);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'deleted_at' => null]);

        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->callAction(DeleteAction::class);
        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->callAction(ForceDeleteAction::class);
        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    public function test_bulk_action_changes_stock_status_for_selected_products(): void
    {
        $this->actingAs(User::factory()->create());

        $products = Product::factory()->count(2)->create(['stock_status' => StockStatus::Available]);

        Livewire::test(ListProducts::class)
            ->callTableBulkAction('setStockStatus', $products, data: ['stock_status' => StockStatus::OutOfStock->value]);

        foreach ($products as $product) {
            $this->assertDatabaseHas('products', ['id' => $product->id, 'stock_status' => StockStatus::OutOfStock->value]);
        }
    }

    public function test_editor_has_full_crud_but_cannot_force_delete_product(): void
    {
        $editor = User::factory()->editor()->create();
        $product = Product::factory()->create();

        $this->assertTrue($editor->can('viewAny', Product::class));
        $this->assertTrue($editor->can('update', $product));
        $this->assertTrue($editor->can('delete', $product));
        $this->assertFalse($editor->can('forceDelete', $product));
    }

    public function test_admin_can_force_delete_product(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create();

        $this->assertTrue($admin->can('forceDelete', $product));
    }
}
