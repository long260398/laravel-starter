<?php

namespace App\Modules\Testimonials\Database\Seeders;

use App\Enums\PublishStatus;
use App\Modules\Testimonials\Models\Testimonial;
use Illuminate\Database\Seeder;

/**
 * Dữ liệu demo cho module Testimonials — đăng ký qua
 * `ModuleRegistry::registerDemoSeeder()` trong `TestimonialsServiceProvider::boot()`,
 * `DemoSpaSeeder` (core) chỉ gọi lại, không biết `Testimonial`. Tự chặn ngoài
 * local/testing — có thể bị gọi trực tiếp qua `--class=`, không chỉ qua
 * DemoSpaSeeder.
 */
class TestimonialsDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        $testimonials = [
            [
                'customer_name' => 'Minh Anh',
                'customer_title' => 'Khách hàng thân thiết',
                'content' => 'Không gian ở Hoa Mai Spa khiến tôi quên hết mệt mỏi sau mỗi buổi làm. Nhân viên tư vấn rất tận tâm.',
                'rating' => 5,
            ],
            [
                'customer_name' => 'Quốc Bảo',
                'customer_title' => null,
                'content' => 'Dịch vụ massage đá nóng thực sự tuyệt vời, tôi ngủ ngon hơn rất nhiều sau mỗi lần đến đây.',
                'rating' => 5,
            ],
            [
                'customer_name' => 'Thu Hà',
                'customer_title' => 'Freelancer',
                'content' => 'Mình rất thích gói chăm sóc da mặt, da sáng và mềm hơn hẳn sau vài buổi.',
                'rating' => 4,
            ],
        ];

        foreach ($testimonials as $data) {
            Testimonial::create([...$data, 'status' => PublishStatus::Published]);
        }
    }
}
