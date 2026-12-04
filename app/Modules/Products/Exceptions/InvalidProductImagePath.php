<?php

namespace App\Modules\Products\Exceptions;

use InvalidArgumentException;

/**
 * Ném khi SyncProductImages nhận một path nằm ngoài "products/images/" hoặc
 * có dấu hiệu path traversal — path do form gửi lên không bao giờ được tin
 * dùng trực tiếp để ghi DB/xóa file trên disk mà không kiểm tra trước.
 */
class InvalidProductImagePath extends InvalidArgumentException
{
    public function __construct(string $path)
    {
        parent::__construct("Đường dẫn ảnh không hợp lệ: {$path}");
    }
}
