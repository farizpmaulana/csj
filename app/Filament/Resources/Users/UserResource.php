<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\User;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Password;
use UnitEnum;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Administration';

    protected static ?string $navigationLabel = 'CMS Users';

    protected static ?string $modelLabel = 'user';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 1;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->is_super_admin;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Account')
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('email')
                            ->email()
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),
                        TextInput::make('password')
                            ->label(fn (string $operation): string => $operation === 'edit' ? 'New password' : 'Password')
                            ->password()
                            ->revealable()
                            ->autocomplete('new-password')
                            ->rule(Password::default())
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->live()
                            ->helperText('Minimum 10 characters with letters and numbers (mixed case & uncompromised password check enforced in production). Leave blank when editing to keep the current password.'),
                        TextInput::make('current_password')
                            ->label('Your Super Admin password')
                            ->password()
                            ->revealable()
                            ->autocomplete('off')
                            ->currentPassword()
                            ->dehydrated(false)
                            ->visible(fn (string $operation, Get $get): bool => $operation === 'edit' && filled($get('password')))
                            ->required(fn (string $operation, Get $get): bool => $operation === 'edit' && filled($get('password')))
                            ->helperText(fn (): string => 'Enter YOUR OWN logged-in Super Admin password ('.(auth()->user()?->email ?? 'current user').'), NOT the edited user\'s old password.'),
                        Toggle::make('is_admin')
                            ->label('Allow CMS access (Editor / Administrator)')
                            ->default(true)
                            ->disabled(fn (?User $record): bool => $record?->is(auth()->user()) ?? false)
                            ->dehydrated(fn (?User $record): bool => ! ($record?->is(auth()->user()) ?? false))
                            ->helperText('Only enabled users can log in to /admin-cms. You cannot revoke your own CMS access.'),
                        Toggle::make('is_super_admin')
                            ->label('Super Administrator (Manage CMS users)')
                            ->default(false)
                            ->disabled(fn (?User $record): bool => $record?->is(auth()->user()) ?? false)
                            ->dehydrated(fn (?User $record): bool => ! ($record?->is(auth()->user()) ?? false))
                            ->helperText('Super Administrators can create, edit, and delete CMS user accounts. Leave off for regular content editors.'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->searchable()
                    ->sortable(),
                IconColumn::make('is_admin')
                    ->label('CMS access')
                    ->boolean(),
                IconColumn::make('is_super_admin')
                    ->label('Super Admin')
                    ->boolean(),
                TextColumn::make('created_at')
                    ->label('Added')
                    ->date()
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_admin')->label('CMS access'),
            ])
            ->defaultSort('name')
            ->recordActions([
                EditAction::make()->slideOver()->modalWidth(Width::TwoExtraLarge),
                DeleteAction::make()
                    ->requiresConfirmation()
                    ->hidden(fn (User $record): bool => $record->is(auth()->user())),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageUsers::route('/'),
        ];
    }
}
