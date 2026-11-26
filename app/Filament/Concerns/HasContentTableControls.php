<?php

namespace App\Filament\Concerns;

use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

trait HasContentTableControls
{
    /**
     * Build publish/hide + trash bulk actions inside a single BulkActionGroup.
     *
     * @return array<BulkActionGroup>
     */
    protected static function makeContentBulkActionGroup(
        string $visibilityColumn = 'is_visible',
        string $publishLabel = 'Publish / Set visible',
        string $hideLabel = 'Hide from website',
    ): array {
        return [
            BulkActionGroup::make([
                BulkAction::make('publish')
                    ->label($publishLabel)
                    ->icon(Heroicon::OutlinedEye)
                    ->color('success')
                    ->requiresConfirmation()
                    ->action(function (Collection $records) use ($visibilityColumn): void {
                        DB::transaction(function () use ($records, $visibilityColumn): void {
                            $records->each->update([$visibilityColumn => true]);
                        });
                    })
                    ->deselectRecordsAfterCompletion(),
                BulkAction::make('hide')
                    ->label($hideLabel)
                    ->icon(Heroicon::OutlinedEyeSlash)
                    ->color('warning')
                    ->requiresConfirmation()
                    ->action(function (Collection $records) use ($visibilityColumn): void {
                        DB::transaction(function () use ($records, $visibilityColumn): void {
                            $records->each->update([$visibilityColumn => false]);
                        });
                    })
                    ->deselectRecordsAfterCompletion(),
                DeleteBulkAction::make(),
                RestoreBulkAction::make(),
                ForceDeleteBulkAction::make(),
            ]),
        ];
    }
}
