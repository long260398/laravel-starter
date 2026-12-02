<?php

namespace Database\Seeders;

use App\Enums\PublishStatus;
use App\Models\Banner;
use App\Models\Post;
use App\Models\Setting;
use App\Support\Modules\ModuleRegistry;
use Illuminate\Database\Seeder;

/**
 * Dữ liệu demo tiếng Việt cho theme spa-natural (xem docs/themes/spa-natural.md)
 * — spa giả "Hoa Mai Spa". Chạy thủ công: `php artisan db:seed --class=DemoSpaSeeder`.
 * Không có ảnh thật (để trống, theme tự render khối tint) — chỉ chặn chạy
 * ngoài local/testing, không đụng tới dữ liệu production.
 *
 * Phần dữ liệu riêng của module (Services, Testimonials, Faq...) nằm trong
 * seeder demo của chính module đó (`app/Modules/{Tên}/Database/Seeders/`),
 * tự đăng ký qua `ModuleRegistry::registerDemoSeeder()` — seeder này không
 * biết tên module nào cụ thể, chỉ lặp lại {@see ModuleRegistry::demoSeeders()}.
 * Module đang tắt thì seeder của nó không đăng ký được, tự bị bỏ qua.
 */
class DemoSpaSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            $this->command?->warn('DemoSpaSeeder chỉ chạy ở môi trường local/testing.');

            return;
        }

        $this->seedSettings();
        $this->seedBanners();
        $this->call(module_registry()->demoSeeders());
        $this->seedPosts();
    }

    private function seedSettings(): void
    {
        $settings = [
            'site_name' => 'Hoa Mai Spa',
            'slogan' => 'Chăm sóc chậm rãi, cho cơ thể và tâm trí',
            'hotline' => '028 7300 1234',
            'contact_email' => 'lienhe@hoamaispa.vn',
            'address' => '12 Đường Hoa Mai, Phường Thảo Điền, TP. Thủ Đức, TP. Hồ Chí Minh',
            'working_hours' => '09:00 - 20:00 (Thứ 2 - Chủ nhật)',
            'facebook_url' => 'https://facebook.com/hoamaispa',
            'zalo_url' => 'https://zalo.me/0987654321',
            'seo_title' => 'Hoa Mai Spa - Chăm sóc & thư giãn',
            'seo_description' => 'Hoa Mai Spa - không gian thư giãn giữa lòng thành phố với liệu trình massage, chăm sóc da và trị liệu toàn diện.',
        ];

        foreach ($settings as $key => $value) {
            Setting::set($key, $value);
        }
    }

    private function seedBanners(): void
    {
        Banner::create([
            'title' => 'Chậm lại một chút, cơ thể bạn xứng đáng được lắng nghe',
            'subtitle' => 'Không gian thư giãn giữa lòng thành phố, nơi mỗi liệu trình được chăm chút như một nghi thức.',
            'image' => '',
            'button_text' => 'Đặt lịch ngay',
            'position' => 'home_slider',
            'status' => PublishStatus::Published,
        ]);

        Banner::create([
            'title' => 'Ưu đãi tháng này',
            'subtitle' => 'Giảm 15% cho khách đặt lịch lần đầu qua Zalo.',
            'image' => '',
            'button_text' => 'Nhận ưu đãi',
            'link_url' => route('contact.create', [], false),
            'position' => 'home_middle',
            'status' => PublishStatus::Published,
        ]);
    }

    private function seedPosts(): void
    {
        $posts = [
            [
                'title' => '5 cách thư giãn tại nhà sau một ngày dài',
                'content' => "Sau một ngày làm việc căng thẳng, chỉ vài phút chăm sóc đúng cách cũng giúp cơ thể hồi phục rõ rệt.\n\nThử tắt đèn chính, bật một ngọn nến thơm dịu và ngâm chân với nước ấm pha gừng khoảng 15 phút trước khi ngủ. Kết hợp vài động tác giãn cơ cổ, vai đơn giản cũng giúp giảm đau mỏi do ngồi lâu.\n\nQuan trọng nhất vẫn là lắng nghe cơ thể — nếu cảm thấy quá mệt, một buổi massage thư giãn tại spa sẽ hiệu quả hơn nhiều so với việc tự xoa bóp qua loa ở nhà.",
            ],
            [
                'title' => 'Vì sao massage thảo mộc tốt cho sức khỏe?',
                'content' => "Massage thảo mộc kết hợp hơi ấm và tinh dầu từ các loại lá cây như sả, gừng, ngải cứu — vừa giúp giãn cơ vừa hỗ trợ lưu thông khí huyết.\n\nHơi ấm từ túi thảo mộc giúp giãn mạch máu dưới da, trong khi các động tác xoa bóp đều tay giúp giảm căng cứng ở vùng lưng, vai và cổ.\n\nNhiều khách hàng chia sẻ rằng sau buổi massage thảo mộc, họ ngủ sâu hơn và tinh thần thoải mái hơn trong vài ngày tiếp theo.",
            ],
            [
                'title' => 'Chọn liệu trình chăm sóc da theo từng loại da',
                'content' => "Da dầu, da khô và da hỗn hợp cần những liệu trình chăm sóc khác nhau để đạt hiệu quả tốt nhất.\n\nVới da dầu, nên ưu tiên các liệu trình làm sạch sâu và kiểm soát nhờn. Da khô cần được cấp ẩm nhiều hơn, trong khi da hỗn hợp thường cần kết hợp cả hai nhóm sản phẩm cho từng vùng khác nhau trên mặt.\n\nNếu chưa chắc da mình thuộc loại nào, bạn có thể đến Hoa Mai Spa để được tư vấn và soi da trước khi chọn liệu trình phù hợp.",
            ],
        ];

        foreach ($posts as $data) {
            Post::create([
                'title' => $data['title'],
                'slug' => str($data['title'])->slug(),
                'content' => $data['content'],
                'status' => PublishStatus::Published,
                'published_at' => now(),
            ]);
        }
    }
}
