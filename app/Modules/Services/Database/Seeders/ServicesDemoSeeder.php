<?php

namespace App\Modules\Services\Database\Seeders;

use App\Enums\PublishStatus;
use App\Modules\Services\Models\Service;
use App\Modules\Services\Models\ServiceCategory;
use Illuminate\Database\Seeder;

/**
 * Dữ liệu demo cho module Services — đăng ký qua
 * `ModuleRegistry::registerDemoSeeder()` trong `ServicesServiceProvider::boot()`,
 * `DemoSpaSeeder` (core) chỉ gọi lại, không biết `Service`/`ServiceCategory`.
 * Tự chặn ngoài local/testing — có thể bị gọi trực tiếp qua `--class=`, không
 * chỉ qua DemoSpaSeeder.
 */
class ServicesDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        $massage = ServiceCategory::create([
            'name' => 'Massage & Trị liệu',
            'slug' => 'massage-tri-lieu',
            'status' => PublishStatus::Published,
        ]);

        $skincare = ServiceCategory::create([
            'name' => 'Chăm sóc da mặt',
            'slug' => 'cham-soc-da-mat',
            'status' => PublishStatus::Published,
        ]);

        $services = [
            [
                'category' => $massage,
                'name' => 'Massage toàn thân thảo mộc',
                'short_description' => 'Xoa bóp bằng túi thảo mộc ấm, thư giãn toàn thân.',
                'price' => 850000,
                'duration' => '90 phút',
                'is_featured' => true,
            ],
            [
                'category' => $massage,
                'name' => 'Massage đá nóng',
                'short_description' => 'Dùng đá bazan làm nóng để giải phóng cơ bắp căng mỏi.',
                'price' => 750000,
                'duration' => '75 phút',
                'is_featured' => true,
            ],
            [
                'category' => $massage,
                'name' => 'Bấm huyệt chân',
                'short_description' => 'Kích thích huyệt đạo lòng bàn chân, lưu thông khí huyết.',
                'price' => 450000,
                'duration' => '45 phút',
                'is_featured' => true,
            ],
            [
                'category' => $massage,
                'name' => 'Massage cổ vai gáy',
                'short_description' => 'Giảm căng mỏi vùng cổ, vai, gáy cho người làm việc văn phòng.',
                'price' => 400000,
                'duration' => '40 phút',
                'is_featured' => false,
            ],
            [
                'category' => $skincare,
                'name' => 'Chăm sóc da mặt chuyên sâu',
                'short_description' => 'Làm sạch sâu, cấp ẩm và phục hồi da bằng tinh chất thiên nhiên.',
                'price' => 650000,
                'duration' => '60 phút',
                'is_featured' => true,
            ],
            [
                'category' => $skincare,
                'name' => 'Trị liệu mụn',
                'short_description' => 'Lộ trình cá nhân hoá theo tình trạng da từng khách.',
                'price' => null,
                'duration' => '60 phút',
                'is_featured' => false,
            ],
            [
                'category' => $skincare,
                'name' => 'Ủ trắng da toàn thân',
                'short_description' => 'Loại bỏ da chết, cấp ẩm và làm sáng da toàn thân.',
                'price' => 550000,
                'duration' => '50 phút',
                'is_featured' => true,
            ],
            [
                'category' => $skincare,
                'name' => 'Gói dưỡng da cô dâu',
                'short_description' => 'Liệu trình chăm sóc da chuyên sâu trước ngày cưới.',
                'price' => 1800000,
                'duration' => '120 phút',
                'is_featured' => true,
            ],
        ];

        foreach ($services as $data) {
            Service::create([
                'service_category_id' => $data['category']->id,
                'name' => $data['name'],
                'slug' => str($data['name'])->slug(),
                'short_description' => $data['short_description'],
                'content' => $data['short_description'],
                'price' => $data['price'],
                'price_note' => $data['price'] !== null ? 'Từ' : null,
                'duration' => $data['duration'],
                'is_featured' => $data['is_featured'],
                'status' => PublishStatus::Published,
            ]);
        }
    }
}
