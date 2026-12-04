<?php

namespace App\Modules\Products\Models;

use App\Contracts\HasMediaUsageLabel;
use App\Enums\PublishStatus;
use App\Models\Concerns\TracksContentMediaUsage;
use App\Models\Concerns\TracksMediaUsage;
use App\Models\Media;
use App\Modules\Products\Database\Factories\ProductFactory;
use App\Modules\Products\Enums\StockStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'category_id', 'name', 'slug', 'sku', 'short_description', 'content', 'image',
    'price', 'sale_price', 'stock_status', 'specs', 'is_featured', 'status',
    'meta_title', 'meta_description', 'sort_order',
])]
class Product extends Model implements HasMediaUsageLabel
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, SoftDeletes, TracksContentMediaUsage, TracksMediaUsage {
        TracksMediaUsage::releaseMediaOnForceDelete as private defaultReleaseMediaOnForceDelete;
    }

    /**
     * @var array<string, string>
     */
    protected array $fileColumns = [];

    protected string $contentMediaColumn = 'content';

    public function __construct(array $attributes = [])
    {
        // STANDARDS.md: code mới không hardcode disk 'public' — $fileColumns
        // không nhận config() làm default property nên phải gán ở đây.
        $this->fileColumns = ['image' => config('media.disk')];

        parent::__construct($attributes);
    }

    protected static function booted(): void
    {
        static::creating(function (Product $product): void {
            $product->sort_order ??= (static::query()->max('sort_order') ?? 0) + 1;
        });

        // Ảnh phụ (product_images) có FK restrictOnDelete — phải xoá từng dòng
        // TRƯỚC khi sản phẩm bị xoá thật khỏi DB (không dùng event
        // `forceDeleted`, lúc đó FK đã chặn DELETE mất rồi). Xoá qua
        // ProductImage::delete() từng dòng (không whereIn()->delete()) để event
        // `deleted` chạy, TracksMediaUsage mới gỡ đúng usage trong kho media.
        static::forceDeleting(function (Product $product): void {
            $product->images()->get()->each(fn (ProductImage $image) => $image->delete());
        });
    }

    /**
     * `content` có thể chứa nhiều ảnh (TracksContentMediaUsage) khác với
     * `image` (TracksMediaUsage, 1 path cố định) — gỡ đúng loại field.
     */
    public function releaseMediaOnForceDelete(string $field, Media $media): ?string
    {
        if ($field === 'content') {
            $this->removeMediaFromContentField('content', $media);

            return null;
        }

        return $this->defaultReleaseMediaOnForceDelete($field, $media);
    }

    /**
     * Model nằm ngoài App\Models nên HasFactory không tự đoán được tên factory
     * (mặc định Laravel chỉ bỏ tiền tố "App\Models\"), phải override thủ công.
     */
    protected static function newFactory(): ProductFactory
    {
        return ProductFactory::new();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PublishStatus::class,
            'stock_status' => StockStatus::class,
            'is_featured' => 'boolean',
            'price' => 'integer',
            'sale_price' => 'integer',
            'specs' => 'array',
        ];
    }

    /**
     * @return BelongsTo<ProductCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'category_id');
    }

    /**
     * @return HasMany<ProductImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    /**
     * HTML của `content` đã được lọc an toàn — dùng giá trị này khi render ra frontend,
     * không render trực tiếp `content` thô (yêu cầu bắt buộc trong docs/STANDARDS.md).
     */
    protected function safeContent(): Attribute
    {
        return Attribute::get(fn (): string => (string) str((string) $this->content)->sanitizeHtml());
    }

    /**
     * Danh mục để hiển thị ngoài web: ẩn khi danh mục đã bị xoá mềm (quan hệ
     * `category()` tự trả `null` vì ProductCategory dùng SoftDeletes — global
     * scope áp luôn cho quan hệ) HOẶC đang ở trạng thái Nháp (cần check tường
     * minh, SoftDeletes không che được nháp). Cả 2 trường hợp coi sản phẩm là
     * "chưa phân loại" ngoài web, không đổi `category_id` trong DB.
     */
    protected function displayCategory(): Attribute
    {
        return Attribute::get(
            fn (): ?ProductCategory => $this->category?->status === PublishStatus::Published ? $this->category : null
        );
    }

    /**
     * Giá thực bán: có giá khuyến mãi thì lấy giá đó, không thì lấy giá gốc.
     */
    protected function effectivePrice(): Attribute
    {
        return Attribute::get(fn (): ?int => $this->sale_price ?? $this->price);
    }

    /**
     * Giá hiển thị: `price` null → "Liên hệ" (qua {@see format_vnd()}), còn lại
     * là giá thực bán ({@see effectivePrice()}) đã định dạng VND.
     */
    protected function priceLabel(): Attribute
    {
        return Attribute::get(fn (): string => $this->price === null ? format_vnd(null) : format_vnd($this->effective_price));
    }

    /**
     * % giảm giá, null khi không có khuyến mãi (thiếu `price` hoặc `sale_price`,
     * hoặc `price` = 0 — tránh chia cho 0).
     */
    protected function discountPercent(): Attribute
    {
        return Attribute::get(function (): ?int {
            if ($this->price === null || $this->sale_price === null || $this->price <= 0) {
                return null;
            }

            return (int) round((1 - $this->sale_price / $this->price) * 100);
        });
    }

    /**
     * Sản phẩm đã xuất bản. Dùng để lấy sản phẩm cho frontend.
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', PublishStatus::Published);
    }

    /**
     * Sản phẩm nổi bật (dùng kèm {@see scopePublished()} ở phía gọi).
     */
    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }
}
