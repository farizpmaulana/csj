<?php

namespace App\Filament\Concerns;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Str;

trait HasAutoSlug
{
    /**
     * Auto-fill the slug field from the source input whenever the slug is blank or matches the previous auto-slug.
     */
    protected static function configureAutoSlugSource(TextInput $input, string $slugField = 'slug'): TextInput
    {
        return $input
            ->live(onBlur: true)
            ->afterStateUpdated(function (Set $set, Get $get, ?string $state, ?string $old) use ($slugField): void {
                $currentSlug = (string) ($get($slugField) ?? '');

                if ($currentSlug === '' || $currentSlug === Str::slug((string) $old)) {
                    $set($slugField, Str::slug((string) $state));
                }
            });
    }

    /**
     * Build a validated, unique slug field matching the public route constraints.
     */
    protected static function makeSlugInput(string $helperText, string $field = 'slug'): TextInput
    {
        return TextInput::make($field)
            ->required()
            ->maxLength(255)
            ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
            ->unique(ignoreRecord: true)
            ->helperText($helperText);
    }
}
