<?php

namespace App\Modules\Products\Filament\Resources\ProductCategories\Schemas;

use App\Enums\PublishStatus;
use App\Filament\Forms\Components\MediaPicker;
use App\Modules\Products\Models\ProductCategory;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class ProductCategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Tên danh mục')
                    ->required()
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (string $operation, $state, callable $set, callable $get): void {
                        if ($operation === 'create' && blank($get('slug'))) {
                            $set('slug', Str::slug($state));
                        }
                    }),
                TextInput::make('slug')
                    ->label('Đường dẫn (slug)')
                    ->required()
                    ->maxLength(255)
                    ->rules([self::uniqueSlugRule()]),
                Textarea::make('description')
                    ->label('Mô tả')
                    ->rows(3)
                    ->columnSpanFull(),
                MediaPicker::make('image')
                    ->label('Ảnh')
                    ->image()
                    ->disk(config('media.disk'))
                    ->directory('product-categories')
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->maxSize(2048),
                Select::make('parent_id')
                    ->label('Danh mục cha')
                    ->options(fn (?ProductCategory $record): array => ProductCategory::query()
                        ->whereNull('parent_id')
                        ->when($record, fn ($query) => $query->whereKeyNot($record->getKey()))
                        ->orderBy('sort_order')
                        ->pluck('name', 'id')
                        ->all())
                    ->disabled(fn (?ProductCategory $record): bool => $record?->children()->exists() ?? false)
                    ->helperText('Chỉ chọn được danh mục gốc (không có cha) — giữ cây danh mục tối đa 2 cấp. Danh mục đang có danh mục con thì không thể trở thành con của danh mục khác.')
                    ->native(false),
                Select::make('status')
                    ->label('Trạng thái')
                    ->options(PublishStatus::class)
                    ->required()
                    ->native(false),
            ]);
    }

    /**
     * Không dùng `->unique(ignoreRecord: true)` mặc định của Filament vì nó
     * không phân biệt được "slug đang nằm trong thùng rác" (bản ghi đã xoá
     * mềm, vẫn chiếm unique index) với "slug đang được dùng" — 2 trường hợp
     * cần 2 thông báo khác nhau cho Admin/Editor.
     */
    private static function uniqueSlugRule(): Closure
    {
        return fn (?ProductCategory $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
            $conflict = ProductCategory::withTrashed()
                ->where('slug', $value)
                ->when($record, fn ($query) => $query->whereKeyNot($record->getKey()))
                ->first();

            if ($conflict === null) {
                return;
            }

            if ($conflict->trashed()) {
                $fail('Slug này đang nằm trong thùng rác — khôi phục hoặc đổi slug.');

                return;
            }

            $fail('Slug này đã được sử dụng.');
        };
    }
}
