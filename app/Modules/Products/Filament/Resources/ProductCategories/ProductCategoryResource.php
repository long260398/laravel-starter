<?php

namespace App\Modules\Products\Filament\Resources\ProductCategories;

use App\Enums\NavigationGroup;
use App\Modules\Products\Filament\Resources\ProductCategories\Pages\CreateProductCategory;
use App\Modules\Products\Filament\Resources\ProductCategories\Pages\EditProductCategory;
use App\Modules\Products\Filament\Resources\ProductCategories\Pages\ListProductCategories;
use App\Modules\Products\Filament\Resources\ProductCategories\Schemas\ProductCategoryForm;
use App\Modules\Products\Filament\Resources\ProductCategories\Tables\ProductCategoriesTable;
use App\Modules\Products\Models\ProductCategory;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class ProductCategoryResource extends Resource
{
    protected static ?string $model = ProductCategory::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static ?string $recordTitleAttribute = 'name';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Content;

    public static function getModelLabel(): string
    {
        return 'Danh mục sản phẩm';
    }

    public static function getPluralModelLabel(): string
    {
        return 'Danh mục sản phẩm';
    }

    public static function getNavigationLabel(): string
    {
        return 'Danh mục sản phẩm';
    }

    public static function form(Schema $schema): Schema
    {
        return ProductCategoryForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ProductCategoriesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProductCategories::route('/'),
            'create' => CreateProductCategory::route('/create'),
            'edit' => EditProductCategory::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
