<?php

namespace App\Modules\Products\Filament\Resources\ProductCategories\Tables;

use App\Enums\PublishStatus;
use App\Modules\Products\Models\ProductCategory;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class ProductCategoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                ImageColumn::make('image')
                    ->label('Ảnh')
                    ->disk(config('media.disk')),
                TextColumn::make('name')
                    ->label('Tên danh mục')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('parent.name')
                    ->label('Danh mục cha')
                    ->placeholder('— (gốc)'),
                TextColumn::make('status')
                    ->label('Trạng thái')
                    ->badge(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Trạng thái')
                    ->options(PublishStatus::class),
                TrashedFilter::make()
                    ->label('Thùng rác'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->modalDescription(fn (ProductCategory $record): string => sprintf(
                        'Xoá mềm danh mục "%s" — %d sản phẩm và %d danh mục con vẫn giữ nguyên liên kết (chỉ tạm ẩn ngoài web như "Chưa phân loại"/"danh mục gốc"). Khôi phục sẽ về như cũ.',
                        $record->name,
                        $record->products()->count(),
                        $record->children()->count(),
                    )),
                RestoreAction::make(),
                ForceDeleteAction::make()
                    ->modalDescription(fn (ProductCategory $record): string => sprintf(
                        'Xoá vĩnh viễn danh mục "%s" sẽ chuyển %d sản phẩm về "Chưa phân loại" và %d danh mục con thành danh mục gốc — không thể hoàn tác.',
                        $record->name,
                        $record->products()->count(),
                        $record->children()->count(),
                    )),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
