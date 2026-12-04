<?php

namespace App\Modules\Products\Filament\Resources\Products\Pages;

use App\Modules\Products\Actions\SyncProductImages;
use App\Modules\Products\Filament\Resources\Products\ProductResource;
use Filament\Resources\Pages\CreateRecord;

class CreateProduct extends CreateRecord
{
    protected static string $resource = ProductResource::class;

    /**
     * @var list<string>
     */
    private array $imagePaths = [];

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->imagePaths = $data['images'] ?? [];

        unset($data['images']);

        return $data;
    }

    protected function afterCreate(): void
    {
        app(SyncProductImages::class)->handle($this->record, $this->imagePaths);
    }
}
