<?php

namespace App\Modules\Products\Models;

use App\Contracts\HasMediaUsageLabel;
use App\Enums\PublishStatus;
use App\Models\Concerns\TracksMediaUsage;
use App\Modules\Products\Database\Factories\ProductCategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Cây danh mục tối đa 2 cấp (gốc – con). Không có cột/cờ nào lưu "độ sâu" hay
 * chặn vòng lặp bằng code — ô "Danh mục cha" trên form chỉ cho chọn danh mục
 * GỐC (`parent_id IS NULL`) và tự khoá khi danh mục đang sửa đã có con (xem
 * ProductCategoryForm). Vì gốc không bao giờ có cha, 1 danh mục con luôn trỏ
 * tới 1 gốc "đóng băng" — vòng lặp và cấp thứ 3 không thể xảy ra, không cần
 * vòng lặp kiểm tra độ sâu/chu trình.
 */
#[Fillable(['parent_id', 'name', 'slug', 'description', 'image', 'sort_order', 'status'])]
class ProductCategory extends Model implements HasMediaUsageLabel
{
    /** @use HasFactory<ProductCategoryFactory> */
    use HasFactory, SoftDeletes, TracksMediaUsage;

    /**
     * @var array<string, string>
     */
    protected array $fileColumns = [];

    public function __construct(array $attributes = [])
    {
        // STANDARDS.md: code mới không hardcode disk 'public' — $fileColumns
        // không nhận config() làm default property nên phải gán ở đây.
        $this->fileColumns = ['image' => config('media.disk')];

        parent::__construct($attributes);
    }

    protected static function booted(): void
    {
        static::creating(function (ProductCategory $category): void {
            $category->sort_order ??= (static::query()->max('sort_order') ?? 0) + 1;
        });

        // Xoá MỀM không đụng category_id/parent_id — sản phẩm/danh mục con vẫn
        // giữ nguyên liên kết, chỉ "tạm ẩn" ngoài web qua scopePublished() và
        // quan hệ parent()/category() (đã tự loại bản ghi trashed vì SoftDeletes
        // áp global scope lên cả quan hệ). Khôi phục là về đúng như cũ, không
        // cần đồng bộ lại gì. Chỉ XOÁ VĨNH VIỄN mới thật sự tách rời.
        static::forceDeleting(function (ProductCategory $category): void {
            $category->products()->update(['category_id' => null]);
            $category->children()->update(['parent_id' => null]);
        });
    }

    /**
     * Model nằm ngoài App\Models nên HasFactory không tự đoán được tên factory
     * (mặc định Laravel chỉ bỏ tiền tố "App\Models\"), phải override thủ công.
     */
    protected static function newFactory(): ProductCategoryFactory
    {
        return ProductCategoryFactory::new();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PublishStatus::class,
        ];
    }

    /**
     * @return BelongsTo<ProductCategory, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'parent_id');
    }

    /**
     * @return HasMany<ProductCategory, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(ProductCategory::class, 'parent_id')->orderBy('sort_order');
    }

    /**
     * @return HasMany<Product, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'category_id');
    }

    /**
     * Danh mục đã xuất bản, sắp theo `sort_order`. Dùng để lấy danh mục cho frontend.
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', PublishStatus::Published)->orderBy('sort_order');
    }
}
