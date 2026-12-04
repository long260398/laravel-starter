<?php

namespace App\Modules\Products\Filament\Resources\Products\Schemas;

use App\Enums\PublishStatus;
use App\Filament\Forms\Components\MediaPicker;
use App\Modules\Products\Enums\StockStatus;
use App\Modules\Products\Models\Product;
use App\Modules\Products\Models\ProductCategory;
use Closure;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\RawJs;
use Illuminate\Support\Str;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Tabs')
                    ->tabs([
                        Tab::make('Thông tin')->schema(self::informationFields()),
                        Tab::make('Ảnh')->schema(self::imageFields()),
                        Tab::make('Giá & tình trạng')->schema(self::pricingFields()),
                        Tab::make('Thông số')->schema(self::specFields()),
                        Tab::make('SEO')->schema(self::seoFields()),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    /**
     * @return array<int, Component>
     */
    private static function informationFields(): array
    {
        return [
            Select::make('category_id')
                ->label('Danh mục')
                ->options(fn (): array => ProductCategory::query()->orderBy('sort_order')->pluck('name', 'id')->all())
                ->helperText('Để trống nếu sản phẩm chưa phân loại.')
                ->native(false),
            TextInput::make('name')
                ->label('Tên sản phẩm')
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
                ->rules(['not_in:category'])
                ->rules([self::uniqueSlugRule()])
                ->validationMessages([
                    'not_in' => 'Đường dẫn không được là "category" (trùng với route danh mục).',
                ]),
            TextInput::make('sku')
                ->label('SKU')
                ->nullable()
                ->unique(ignoreRecord: true)
                ->maxLength(100),
            TextInput::make('short_description')
                ->label('Mô tả ngắn')
                ->maxLength(255),
            RichEditor::make('content')
                ->label('Nội dung')
                ->required()
                ->fileAttachmentsDisk(config('media.disk'))
                ->fileAttachmentsDirectory('content')
                ->columnSpanFull(),
            Toggle::make('is_featured')
                ->label('Sản phẩm nổi bật'),
            Select::make('status')
                ->label('Trạng thái')
                ->options(PublishStatus::class)
                ->required()
                ->native(false),
        ];
    }

    /**
     * @return array<int, Component>
     */
    private static function imageFields(): array
    {
        return [
            MediaPicker::make('image')
                ->label('Ảnh chính')
                ->image()
                ->disk(config('media.disk'))
                ->directory('products')
                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                ->maxSize(2048),
            MediaPicker::make('images', multipleActionLabel: 'Thêm ảnh phụ')
                ->label('Ảnh phụ')
                ->helperText('Kéo thả để đổi thứ tự hiển thị.')
                ->multiple()
                ->reorderable()
                ->appendFiles()
                ->panelLayout('grid')
                ->image()
                ->disk(config('media.disk'))
                ->directory('products/images')
                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                ->maxSize(2048)
                ->maxFiles(20)
                ->columnSpanFull(),
        ];
    }

    /**
     * @return array<int, Component>
     */
    private static function pricingFields(): array
    {
        return [
            TextInput::make('price')
                ->label('Giá')
                ->live(onBlur: true)
                ->mask(RawJs::make("\$money(\$input, ',', '.', 0)"))
                ->stripCharacters('.')
                ->numeric()
                ->minValue(0)
                ->suffix('₫')
                ->helperText('Để trống nếu muốn hiển thị "Liên hệ".'),
            TextInput::make('sale_price')
                ->label('Giá khuyến mãi')
                ->mask(RawJs::make("\$money(\$input, ',', '.', 0)"))
                ->stripCharacters('.')
                ->numeric()
                ->minValue(0)
                ->suffix('₫')
                ->helperText('Phải nhỏ hơn Giá. Để trống nếu không có khuyến mãi.')
                ->rules([self::salePriceLessThanPriceRule()]),
            Select::make('stock_status')
                ->label('Tình trạng kho')
                ->options(StockStatus::class)
                ->required()
                ->native(false),
        ];
    }

    /**
     * @return array<int, Component>
     */
    private static function specFields(): array
    {
        return [
            Repeater::make('specs')
                ->label('Thông số kỹ thuật')
                ->schema([
                    TextInput::make('label')
                        ->label('Nhãn')
                        ->required()
                        ->placeholder('Vd: Công suất'),
                    TextInput::make('value')
                        ->label('Giá trị')
                        ->required()
                        ->placeholder('Vd: 1800W'),
                ])
                ->columns(2)
                ->reorderable()
                ->default([])
                ->addActionLabel('Thêm thông số')
                ->columnSpanFull(),
        ];
    }

    /**
     * @return array<int, Component>
     */
    private static function seoFields(): array
    {
        return [
            TextInput::make('meta_title')
                ->label('Meta title')
                ->maxLength(255)
                ->helperText('Để trống sẽ tự dùng tên sản phẩm.'),
            Textarea::make('meta_description')
                ->label('Meta description')
                ->maxLength(300)
                ->rows(3)
                ->helperText('Để trống sẽ tự dùng mô tả ngắn/nội dung sản phẩm.'),
        ];
    }

    /**
     * Không dùng `->unique(ignoreRecord: true)` mặc định của Filament vì nó
     * không phân biệt được "slug đang nằm trong thùng rác" (bản ghi đã xoá
     * mềm, vẫn chiếm unique index) với "slug đang được dùng" — 2 trường hợp
     * cần 2 thông báo khác nhau cho Admin/Editor.
     */
    private static function uniqueSlugRule(): Closure
    {
        return fn (?Product $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
            $conflict = Product::withTrashed()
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

    /**
     * Giá khuyến mãi phải nhỏ hơn Giá — và không được đặt khuyến mãi khi Giá
     * còn trống (sản phẩm "Liên hệ" không có khuyến mãi để so sánh).
     */
    private static function salePriceLessThanPriceRule(): Closure
    {
        return fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
            if ($value === null || $value === '') {
                return;
            }

            $price = $get('price');

            if ($price === null || $price === '') {
                $fail('Phải nhập Giá trước khi đặt Giá khuyến mãi.');

                return;
            }

            if ((int) $value >= (int) $price) {
                $fail('Giá khuyến mãi phải nhỏ hơn Giá.');
            }
        };
    }
}
