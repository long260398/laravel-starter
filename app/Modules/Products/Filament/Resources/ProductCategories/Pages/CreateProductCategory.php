<?php

namespace App\Modules\Products\Filament\Resources\ProductCategories\Pages;

use App\Modules\Products\Filament\Resources\ProductCategories\ProductCategoryResource;
use Filament\Resources\Pages\CreateRecord;

class CreateProductCategory extends CreateRecord
{
    protected static string $resource = ProductCategoryResource::class;
}
