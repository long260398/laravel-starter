<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Config;
use Tests\Concerns\WithTemporaryEnv;
use Tests\TestCase;

/**
 * `DemoSpaSeeder` chỉ lặp `module_registry()->demoSeeders()` (xem
 * docs/STANDARDS.md mục "Module tùy chọn") — module nào tắt thì seeder demo
 * của nó không đăng ký được, tự biến mất khỏi danh sách, không gây lỗi cho
 * seeder của module khác hay cho core. Test này tắt TỪNG module một (so với
 * mặc định "mọi module bật" của phpunit.xml) rồi chạy `db:seed` thật để xác
 * nhận đúng điều đó — không chỉ đọc code.
 *
 * Đổi env giữa chừng 1 test (không phải ở `setUp()`) rồi gọi lại
 * `refreshApplication()` để Laravel boot app mới đọc đúng giá trị — xem
 * {@see WithTemporaryEnv}. App mới có DB connection sqlite `:memory:` RIÊNG
 * (không chia sẻ với app cũ), nên phải tự `migrate:fresh` lại trước khi seed.
 */
class ModuleDemoSeederTest extends TestCase
{
    use WithTemporaryEnv;

    public function test_seeding_succeeds_with_each_module_disabled_one_at_a_time(): void
    {
        foreach (array_keys(Config::get('modules', [])) as $moduleKey) {
            $envKey = 'MODULE_'.strtoupper($moduleKey);

            $this->setTemporaryEnv([$envKey => 'false']);
            $this->refreshApplication();

            $this->artisan('migrate:fresh', [
                '--path' => [database_path('migrations'), ...$this->allModuleMigrationPaths()],
                '--realpath' => true,
                '--force' => true,
            ])->run();

            $exitCode = $this->artisan('db:seed', [
                '--class' => 'DemoSpaSeeder',
                '--force' => true,
            ])->run();

            $this->assertSame(0, $exitCode, "php artisan db:seed lỗi khi tắt module [{$moduleKey}].");

            // Trả module này về bật lại trước khi sang module kế tiếp — mỗi
            // lượt chỉ tắt đúng 1 module, không cộng dồn.
            $this->setTemporaryEnv([$envKey => 'true']);
        }
    }
}
