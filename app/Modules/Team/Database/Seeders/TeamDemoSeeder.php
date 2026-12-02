<?php

namespace App\Modules\Team\Database\Seeders;

use App\Enums\PublishStatus;
use App\Modules\Team\Models\TeamMember;
use Illuminate\Database\Seeder;

/**
 * Dữ liệu demo cho module Team — đăng ký qua
 * `ModuleRegistry::registerDemoSeeder()` trong `TeamServiceProvider::boot()`,
 * `DemoSpaSeeder` (core) chỉ gọi lại, không biết `TeamMember`. Tự chặn ngoài
 * local/testing — có thể bị gọi trực tiếp qua `--class=`, không chỉ qua
 * DemoSpaSeeder.
 *
 * `updateOrCreate` theo `slug` — chạy lại nhiều lần không tạo trùng bản ghi.
 */
class TeamDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        $members = [
            [
                'name' => 'Nguyễn Thị Lan',
                'title' => 'Kỹ thuật viên chính',
                'department' => 'Kỹ thuật viên',
                'short_bio' => 'Hơn 8 năm gắn bó với nghề massage trị liệu, Lan luôn nhẹ nhàng và tinh tế trong từng động tác.',
                'years_experience' => 8,
                'specialties' => ['Massage trị liệu', 'Chăm sóc da mặt'],
                'is_featured' => true,
                'status' => PublishStatus::Published,
                'sort_order' => 1,
            ],
            [
                'name' => 'Trần Minh Anh',
                'title' => 'Chuyên viên chăm sóc da',
                'department' => 'Kỹ thuật viên',
                'short_bio' => 'Minh Anh am hiểu từng loại da, luôn tư vấn liệu trình phù hợp nhất cho khách hàng.',
                'years_experience' => 5,
                'specialties' => ['Chăm sóc da mặt', 'Trị liệu mụn'],
                'is_featured' => true,
                'status' => PublishStatus::Published,
                'sort_order' => 2,
            ],
            [
                'name' => 'Phạm Thu Hương',
                'title' => 'Kỹ thuật viên massage',
                'department' => 'Kỹ thuật viên',
                'short_bio' => 'Hương chuyên các liệu trình massage đá nóng và bấm huyệt, giúp khách thư giãn sâu.',
                'years_experience' => 3,
                'specialties' => ['Massage đá nóng', 'Bấm huyệt chân'],
                'is_featured' => false,
                'status' => PublishStatus::Published,
                'sort_order' => 3,
            ],
            [
                'name' => 'Lê Văn Khoa',
                'title' => 'Kỹ thuật viên trị liệu',
                'department' => 'Kỹ thuật viên',
                'short_bio' => 'Khoa mới gia nhập đội ngũ, đang hoàn thiện hồ sơ trước khi lên trang giới thiệu chính thức.',
                'years_experience' => 6,
                'specialties' => ['Trị liệu cột sống'],
                'is_featured' => false,
                'status' => PublishStatus::Draft,
                'sort_order' => 4,
            ],
            [
                'name' => 'Vũ Ngọc Mai',
                'title' => 'Lễ tân trưởng',
                'department' => 'Lễ tân',
                'short_bio' => 'Mai luôn đón khách bằng nụ cười thân thiện và sắp xếp lịch hẹn chu đáo, chính xác.',
                'years_experience' => 4,
                'specialties' => ['Tư vấn dịch vụ', 'Chăm sóc khách hàng'],
                'is_featured' => true,
                'status' => PublishStatus::Published,
                'sort_order' => 5,
            ],
            [
                'name' => 'Đỗ Gia Hân',
                'title' => 'Lễ tân',
                'department' => 'Lễ tân',
                'short_bio' => 'Hân hỗ trợ đặt lịch và giải đáp thắc mắc của khách hàng qua điện thoại và Zalo.',
                'years_experience' => 1,
                'specialties' => ['Đặt lịch', 'Hỗ trợ khách hàng'],
                'is_featured' => false,
                'status' => PublishStatus::Published,
                'sort_order' => 6,
            ],
        ];

        foreach ($members as $data) {
            TeamMember::query()->updateOrCreate(
                ['slug' => str($data['name'])->slug()],
                [...$data, 'slug' => str($data['name'])->slug()],
            );
        }
    }
}
