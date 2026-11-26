<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Concerns\HasBackAction;
use App\Filament\Resources\Products\ProductResource;
use Filament\Resources\Pages\CreateRecord;

class CreateProduct extends CreateRecord
{
    use HasBackAction;

    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            static::makeBackAction('Back to Products', ProductResource::getUrl('index')),
        ];
    }
}
