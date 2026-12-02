<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Mọi module phải tách rời hoàn toàn: xoá app/Modules/{Tên} + entry của nó
 * trong config/modules.php phải sạch, không còn chỗ nào khác tham chiếu tới
 * module đó (xem docs/STANDARDS.md mục "Module tùy chọn"). Tổng quát hoá từ
 * BookingModuleIsolationTest (trước đây chỉ kiểm Booking) để module mới (Team,
 * và sau này) được kiểm tra miễn phí — không cần viết test cách ly riêng.
 *
 * KHÔNG khớp theo tên thư mục/từ khoá tự do (`\bServices\b` sẽ khớp
 * config/services.php của Laravel, `\bTeam\b` là từ thông dụng) — khớp theo
 * dấu hiệu tham chiếu code thật mà module tạo ra: namespace đầy đủ, view
 * namespace, tên route, config dot-path, biến env.
 *
 * Chỉ quét code "chạy thật" (app/, routes/, config/, resources/, database/) —
 * không quét `tests/`: test của module (giống ServiceModuleDisabledTest...)
 * vẫn sống ở `tests/` theo convention hiện có và tất nhiên phải nhắc tới tên
 * module rất nhiều — việc đó không phải rò rỉ phụ thuộc.
 */
class ModuleIsolationTest extends TestCase
{
    public function test_no_module_leaks_outside_its_own_directory(): void
    {
        foreach (config('modules', []) as $moduleKey => $module) {
            $moduleDir = basename($module['path']);

            $offenders = self::findModuleLeaks(
                directories: $this->scannedRoots(),
                moduleDir: $moduleDir,
                moduleKey: $moduleKey,
                excludeSubstrings: [
                    'config/modules.php',
                    'phpunit.xml',
                    '.env.example',
                    '/docs/',
                    "app/Modules/{$moduleDir}/",
                    "/views/modules/{$moduleKey}/",
                ],
            );

            $relativeOffenders = array_map($this->toRelativePath(...), $offenders);

            $this->assertSame(
                [],
                $relativeOffenders,
                "Các file dưới đây nằm ngoài app/Modules/{$moduleDir} nhưng tham chiếu module [{$moduleKey}]:\n".implode("\n", $relativeOffenders)
            );
        }
    }

    /**
     * Tự kiểm cơ chế quét: chèn 1 dấu hiệu leak giả (namespace của Booking)
     * vào 1 thư mục TẠM, nằm ngoài mọi thư mục module thật — xác nhận
     * {@see findModuleLeaks()} vẫn phát hiện được, trước khi tin tưởng kết
     * quả "pass" ở test chính (test chính không bao giờ tình cờ có 0 offender
     * chỉ vì logic quét bị hỏng, ví dụ exclude nhầm hết mọi thứ).
     */
    public function test_the_scanner_itself_detects_a_planted_leak(): void
    {
        $tmpDir = sys_get_temp_dir().'/module-leak-check-'.uniqid();
        File::ensureDirectoryExists($tmpDir);
        File::put($tmpDir.'/leaky.php', "<?php // App\\Modules\\Booking leak giả, tạo riêng cho test này\n");

        try {
            $offenders = self::findModuleLeaks(
                directories: [$tmpDir],
                moduleDir: 'Booking',
                moduleKey: 'booking',
            );

            $this->assertNotEmpty($offenders, 'Cơ chế quét không phát hiện được leak giả — không thể tin tưởng kết quả "pass" ở test chính.');
        } finally {
            File::deleteDirectory($tmpDir);
        }
    }

    /**
     * @return array<int, string>
     */
    private function scannedRoots(): array
    {
        return collect(['app', 'routes', 'config', 'resources', 'database'])
            ->map(fn (string $root): string => base_path($root))
            ->filter(fn (string $path): bool => is_dir($path))
            ->values()
            ->all();
    }

    /**
     * Hàm quét thuần — nhận danh sách thư mục cần quét làm tham số (không
     * hardcode app/routes/config/resources/database bên trong), để
     * {@see test_the_scanner_itself_detects_a_planted_leak()} gọi được trên 1
     * thư mục tạm bất kỳ.
     *
     * @param  array<int, string>  $directories  Thư mục tuyệt đối cần quét.
     * @param  array<int, string>  $excludeSubstrings  File có đường dẫn (đã chuẩn hoá dấu /) chứa 1 trong các chuỗi này sẽ bị loại.
     * @return array<int, string> Đường dẫn tuyệt đối của các file có leak.
     */
    public static function findModuleLeaks(array $directories, string $moduleDir, string $moduleKey, array $excludeSubstrings = []): array
    {
        $signatures = [
            "App\\Modules\\{$moduleDir}",
            "{$moduleKey}::",
            "route('{$moduleKey}.",
            "Route::has('{$moduleKey}.",
            "modules.{$moduleKey}",
            'MODULE_'.strtoupper($moduleKey),
        ];

        $sourceExtensions = ['php', 'js', 'css', 'json'];

        return collect($directories)
            ->filter(fn (string $dir): bool => is_dir($dir))
            ->flatMap(fn (string $dir) => File::allFiles($dir))
            ->filter(fn ($file): bool => in_array($file->getExtension(), $sourceExtensions, true))
            ->map(fn ($file): string => $file->getPathname())
            ->reject(function (string $path) use ($excludeSubstrings): bool {
                $normalized = str_replace('\\', '/', $path);

                foreach ($excludeSubstrings as $exclude) {
                    if (str_contains($normalized, $exclude)) {
                        return true;
                    }
                }

                return false;
            })
            ->filter(function (string $path) use ($signatures): bool {
                $content = File::get($path);

                foreach ($signatures as $signature) {
                    if (str_contains($content, $signature)) {
                        return true;
                    }
                }

                return false;
            })
            ->values()
            ->all();
    }

    private function toRelativePath(string $absolutePath): string
    {
        return str_replace('\\', '/', str_replace(base_path().DIRECTORY_SEPARATOR, '', $absolutePath));
    }
}
