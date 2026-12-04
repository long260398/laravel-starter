<?php

namespace App\Modules\Products\Models;

use App\Contracts\HasMediaUsageLabel;
use App\Models\Concerns\TracksMediaUsage;
use App\Models\Media;
use App\Modules\Products\Database\Factories\ProductImageFactory;
use App\Modules\Products\Filament\Resources\Products\ProductResource;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Không dùng SoftDeletes: ảnh không cần "thùng rác" riêng (chỉ Product mới
 * soft delete). delete() ở đây đã là xóa vĩnh viễn duy nhất, nên
 * TracksMediaUsage gỡ usage ngay ở event `deleted` (xem
 * App\Models\Concerns\TracksMediaUsage).
 */
#[Fillable(['product_id', 'image', 'caption', 'sort_order'])]
class ProductImage extends Model implements HasMediaUsageLabel
{
    /** @use HasFactory<ProductImageFactory> */
    use HasFactory, TracksMediaUsage;

    /**
     * @var array<string, string>
     */
    protected array $fileColumns = [];

    public function __construct(array $attributes = [])
    {
        $this->fileColumns = ['image' => config('media.disk')];

        parent::__construct($attributes);
    }

    protected static function booted(): void
    {
        static::creating(function (ProductImage $image): void {
            $image->sort_order ??= (static::query()
                ->where('product_id', $image->product_id)
                ->max('sort_order') ?? 0) + 1;
        });
    }

    /**
     * Model nằm ngoài App\Models nên HasFactory không tự đoán được tên factory
     * (mặc định Laravel chỉ bỏ tiền tố "App\Models\"), phải override thủ công.
     */
    protected static function newFactory(): ProductImageFactory
    {
        return ProductImageFactory::new();
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Ảnh không có trang sửa riêng (chỉ sửa qua ô "Ảnh phụ" của sản phẩm) —
     * trỏ thẳng về trang sửa sản phẩm cha thay vì dùng mặc định của trait.
     */
    public function mediaUsageLabel(): string
    {
        return 'Ảnh phụ của sản phẩm: '.($this->product?->name ?? '#'.$this->product_id);
    }

    public function mediaUsageUrl(): ?string
    {
        if ($this->product_id === null) {
            return null;
        }

        return ProductResource::getUrl('edit', ['record' => $this->product_id]);
    }

    /**
     * `image` là cột NOT NULL và ảnh không có ý nghĩa gì nếu thiếu file — xóa
     * hẳn dòng ảnh khỏi sản phẩm thay vì đặt về null (sẽ tự gỡ usage qua event
     * `deleted` của TracksMediaUsage, xem docblock ở đầu class).
     */
    public function releaseMediaOnForceDelete(string $field, Media $media): ?string
    {
        $this->delete();

        return null;
    }
}
