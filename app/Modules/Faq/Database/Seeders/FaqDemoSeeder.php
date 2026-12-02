<?php

namespace App\Modules\Faq\Database\Seeders;

use App\Enums\PublishStatus;
use App\Modules\Faq\Models\Faq;
use Illuminate\Database\Seeder;

/**
 * Dữ liệu demo cho module Faq — đăng ký qua
 * `ModuleRegistry::registerDemoSeeder()` trong `FaqServiceProvider::boot()`,
 * `DemoSpaSeeder` (core) chỉ gọi lại, không biết `Faq`. Tự chặn ngoài
 * local/testing — có thể bị gọi trực tiếp qua `--class=`, không chỉ qua
 * DemoSpaSeeder.
 */
class FaqDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        $faqs = [
            [
                'question' => 'Tôi cần đặt lịch trước bao lâu?',
                'answer' => 'Bạn nên đặt lịch trước ít nhất 1 ngày qua Zalo hoặc hotline để được giữ đúng giờ mong muốn.',
            ],
            [
                'question' => 'Hoa Mai Spa có phục vụ khách theo nhóm không?',
                'answer' => 'Có, chúng tôi nhận đặt lịch cho nhóm từ 2 khách trở lên, vui lòng liên hệ trước để được bố trí phòng phù hợp.',
            ],
            [
                'question' => 'Tôi có thể đổi hoặc hủy lịch hẹn không?',
                'answer' => 'Bạn có thể đổi lịch miễn phí nếu báo trước 4 giờ. Hủy sát giờ hẹn có thể mất phí giữ chỗ.',
            ],
            [
                'question' => 'Spa có sản phẩm dành cho da nhạy cảm không?',
                'answer' => 'Có, toàn bộ sản phẩm chăm sóc da tại Hoa Mai Spa đều chiết xuất từ thiên nhiên, phù hợp với da nhạy cảm.',
            ],
            [
                'question' => 'Hoa Mai Spa có hình thức thanh toán nào?',
                'answer' => 'Chúng tôi nhận thanh toán bằng tiền mặt, chuyển khoản và ví điện tử.',
            ],
        ];

        foreach ($faqs as $data) {
            Faq::create([...$data, 'status' => PublishStatus::Published]);
        }
    }
}
