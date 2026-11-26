<?php

namespace App\Filament\Resources\Articles\Pages;

use App\Filament\Concerns\HasBackAction;
use App\Filament\Resources\Articles\ArticleResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditArticle extends EditRecord
{
    use HasBackAction;

    protected static string $resource = ArticleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            static::makeBackAction('Back to Articles', ArticleResource::getUrl('index')),
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
