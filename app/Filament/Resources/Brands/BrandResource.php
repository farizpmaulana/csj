<?php

namespace App\Filament\Resources\Brands;

use App\Filament\Concerns\HasAutoSlug;
use App\Filament\Concerns\HasContentTableControls;
use App\Filament\Concerns\HasOrderActions;
use App\Filament\Resources\Brands\Pages\ManageBrands;
use App\Models\Brand;
use App\Support\Media;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class BrandResource extends Resource
{
    use HasAutoSlug;
    use HasContentTableControls;
    use HasOrderActions;

    protected static ?string $model = Brand::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $navigationLabel = 'Partners';

    protected static ?string $modelLabel = 'partner';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Details')
                    ->schema([
                        static::configureAutoSlugSource(
                            TextInput::make('name')
                                ->required()
                                ->maxLength(255)
                        ),
                        static::makeSlugInput('Used in the address, for example /products/bosch.'),
                        TextInput::make('headline')
                            ->maxLength(255),
                        Textarea::make('intro')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
                Section::make('Card image')
                    ->schema([
                        FileUpload::make('card_image')
                            ->label('Image')
                            ->image()
                            ->acceptedFileTypes(Media::RASTER_MIME_TYPES)
                            ->maxSize(5120)
                            ->imagePreviewHeight('200')
                            ->disk('public')
                            ->directory('images/partners')
                            ->visibility('public'),
                        TextInput::make('card_alt')
                            ->label('Alt text')
                            ->maxLength(255),
                    ]),
                Section::make('SEO')
                    ->schema([
                        TextInput::make('seo_title')
                            ->label('Meta title')
                            ->maxLength(255)
                            ->columnSpanFull(),
                    ]),
                Section::make('Visibility')
                    ->schema([
                        TextInput::make('position')
                            ->label('Order')
                            ->numeric()
                            ->required()
                            ->default(0)
                            ->helperText('Lower numbers appear first.'),
                        Toggle::make('is_visible')
                            ->label('Visible on the website')
                            ->default(true),
                        Toggle::make('featured_on_main_page')
                            ->label('Featured on main page')
                            ->default(true),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                ImageColumn::make('card_image')
                    ->label('Image')
                    ->disk('public')
                    ->height(40),
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('slug')
                    ->searchable(),
                TextColumn::make('products_count')
                    ->label('Products')
                    ->counts('products')
                    ->sortable(),
                IconColumn::make('is_visible')
                    ->label('Visible')
                    ->boolean(),
                IconColumn::make('featured_on_main_page')
                    ->label('Featured on main page')
                    ->boolean(),
                ...static::getOrderColumns(),
            ])
            ->filters([
                TernaryFilter::make('is_visible')->label('Visible'),
                TrashedFilter::make(),
            ])
            ->defaultSort('position')
            ->reorderable('position')
            ->recordActions([
                ...static::getOrderActions(),
                EditAction::make()->slideOver()->modalWidth(Width::TwoExtraLarge),
                DeleteAction::make(),
                RestoreAction::make(),
                ForceDeleteAction::make(),
            ])
            ->toolbarActions(static::makeContentBulkActionGroup());
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageBrands::route('/'),
        ];
    }
}
