<?php

namespace App\Filament\Concerns;

use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

trait HasBackAction
{
    /**
     * Build a header navigation action back to a listing or dashboard page.
     */
    protected static function makeBackAction(string $label, string $url): Action
    {
        return Action::make('back')
            ->label($label)
            ->icon(Heroicon::OutlinedArrowLeft)
            ->color('gray')
            ->outlined()
            ->url($url);
    }
}
