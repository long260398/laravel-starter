<?php

namespace App\Modules\Products\Database\Seeders;

use App\Enums\PublishStatus;
use App\Modules\Products\Enums\StockStatus;
use App\Modules\Products\Models\Product;
use App\Modules\Products\Models\ProductCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Dữ liệu demo cho module Products — đăng ký qua
 * `ModuleRegistry::registerDemoSeeder()` trong `ProductsServiceProvider::boot()`,
 * `DemoSpaSeeder` (core) chỉ gọi lại, không biết `Product`. Tự chặn ngoài
 * local/testing — có thể bị gọi trực tiếp qua `--class=`, không chỉ qua
 * DemoSpaSeeder.
 *
 * `updateOrCreate` theo `slug` — chạy lại nhiều lần không tạo trùng bản ghi.
 * 1 cặp danh mục cha–con để demo luôn có dữ liệu thật cho cây 2 cấp.
 */
class ProductsDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        $kitchen = $this->category('Đồ gia dụng nhà bếp', null, 1);
        $pots = $this->category('Nồi & chảo', $kitchen, 1);
        $appliances = $this->category('Thiết bị điện gia dụng', null, 2);

        $products = [
            [
                'name' => 'Nồi cơm điện 1.8L',
                'category_id' => $appliances->id,
                'short_description' => 'Nồi cơm điện nắp gài, lòng nồi phủ chống dính.',
                'content' => '<p>Nồi cơm điện dung tích 1.8L phù hợp gia đình 3-5 người, nấu cơm chín đều, giữ ấm tự động.</p>',
                'price' => 850_000,
                'stock_status' => StockStatus::Available,
                'is_featured' => true,
                'status' => PublishStatus::Published,
                'specs' => [
                    ['label' => 'Công suất', 'value' => '700W'],
                    ['label' => 'Dung tích', 'value' => '1.8L'],
                ],
            ],
            [
                'name' => 'Chảo chống dính 28cm',
                'category_id' => $pots->id,
                'short_description' => 'Chảo chống dính đáy từ, dùng được trên mọi loại bếp.',
                'content' => '<p>Chảo chống dính 28cm, đáy dày 3 lớp giúp truyền nhiệt đều, chống cong vênh.</p>',
                'price' => 320_000,
                'stock_status' => StockStatus::Available,
                'status' => PublishStatus::Published,
                'specs' => [
                    ['label' => 'Đường kính', 'value' => '28cm'],
                ],
            ],
            [
                'name' => 'Bếp hồng ngoại đôi',
                'category_id' => $appliances->id,
                'short_description' => 'Bếp hồng ngoại 2 vùng nấu, mặt kính chịu nhiệt.',
                'content' => '<p>Bếp hồng ngoại đôi công suất lớn, 2 vùng nấu độc lập, phù hợp nấu nhiều món cùng lúc.</p>',
                'price' => 1_250_000,
                'sale_price' => 950_000,
                'stock_status' => StockStatus::Available,
                'is_featured' => true,
                'status' => PublishStatus::Published,
                'specs' => [
                    ['label' => 'Công suất', 'value' => '2200W'],
                    ['label' => 'Số vùng nấu', 'value' => '2'],
                ],
            ],
            [
                'name' => 'Bình giữ nhiệt 1.7L',
                'category_id' => $kitchen->id,
                'short_description' => 'Bình giữ nhiệt inox 304, giữ nóng/lạnh lên đến 12 giờ.',
                'content' => '<p>Bình giữ nhiệt dung tích lớn, phù hợp dùng chung cho cả gia đình.</p>',
                'price' => 280_000,
                'stock_status' => StockStatus::Available,
                'status' => PublishStatus::Published,
                'specs' => [
                    ['label' => 'Dung tích', 'value' => '1.7L'],
                ],
            ],
            [
                'name' => 'Máy xay sinh tố đa năng',
                'category_id' => $appliances->id,
                'short_description' => 'Máy xay sinh tố công suất mạnh, cối xay inox.',
                'content' => '<p>Máy xay sinh tố đa năng, xay nhuyễn mọi loại rau củ quả, giá liên hệ theo thời điểm.</p>',
                'price' => null,
                'stock_status' => StockStatus::ContactRequired,
                'status' => PublishStatus::Published,
            ],
            [
                'name' => 'Nồi áp suất điện',
                'category_id' => $appliances->id,
                'short_description' => 'Nồi áp suất điện đa chức năng, nấu nhanh tiết kiệm điện.',
                'content' => '<p>Nồi áp suất điện với nhiều chế độ nấu tự động, an toàn với van xả áp tự động.</p>',
                'price' => 1_850_000,
                'stock_status' => StockStatus::OutOfStock,
                'status' => PublishStatus::Published,
            ],
            [
                'name' => 'Bộ nồi inox 5 món',
                'category_id' => $kitchen->id,
                'short_description' => 'Bộ nồi inox 5 món đầy đủ kích cỡ, đáy 3 lớp.',
                'content' => '<p>Bộ nồi inox 304 cao cấp gồm 5 nồi kích cỡ khác nhau, phù hợp mọi nhu cầu nấu nướng.</p>',
                'price' => 1_450_000,
                'stock_status' => StockStatus::Available,
                'status' => PublishStatus::Published,
            ],
            [
                'name' => 'Chảo wok cán gỗ',
                'category_id' => $pots->id,
                'short_description' => 'Chảo wok sâu lòng, cán gỗ chống nóng.',
                'content' => '<p>Chảo wok phù hợp xào, chiên, rang với lượng lớn thực phẩm.</p>',
                'price' => 390_000,
                'stock_status' => StockStatus::Available,
                'status' => PublishStatus::Published,
            ],
            [
                'name' => 'Ấm siêu tốc 1.8L',
                'category_id' => $appliances->id,
                'short_description' => 'Ấm siêu tốc vỏ inox, tự ngắt khi sôi.',
                'content' => '<p>Ấm siêu tốc đun sôi nhanh, sắp về hàng trong thời gian tới.</p>',
                'price' => 320_000,
                'stock_status' => StockStatus::PreOrder,
                'status' => PublishStatus::Published,
            ],
            [
                'name' => 'Bộ dao bếp 6 món',
                'category_id' => $kitchen->id,
                'short_description' => 'Bộ dao bếp inox 6 món kèm giá đựng.',
                'content' => '<p>Bộ dao bếp đang hoàn thiện mô tả sản phẩm trước khi xuất bản.</p>',
                'price' => 560_000,
                'stock_status' => StockStatus::Available,
                'status' => PublishStatus::Draft,
            ],
        ];

        foreach ($products as $data) {
            $slug = Str::slug($data['name']);

            Product::query()->updateOrCreate(['slug' => $slug], [...$data, 'slug' => $slug]);
        }
    }

    private function category(string $name, ?ProductCategory $parent, int $sortOrder): ProductCategory
    {
        $slug = Str::slug($name);

        return ProductCategory::query()->updateOrCreate(['slug' => $slug], [
            'parent_id' => $parent?->id,
            'name' => $name,
            'slug' => $slug,
            'status' => PublishStatus::Published,
            'sort_order' => $sortOrder,
        ]);
    }
}
