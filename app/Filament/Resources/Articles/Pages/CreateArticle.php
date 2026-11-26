<?php

namespace App\Filament\Resources\Articles\Pages;

use App\Filament\Concerns\HasBackAction;
use App\Filament\Resources\Articles\ArticleResource;
use Filament\Resources\Pages\CreateRecord;

class CreateArticle extends CreateRecord
{
    use HasBackAction;

    protected static string $resource = ArticleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            static::makeBackAction('Back to Articles', ArticleResource::getUrl('index')),
        ];
    }
}
