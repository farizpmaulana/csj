<?php

namespace App\Filament\Resources\HeroSlides;

use App\Filament\Concerns\HasContentTableControls;
use App\Filament\Concerns\HasOrderActions;
use App\Filament\Resources\HeroSlides\Pages\ManageHeroSlides;
use App\Models\HeroSlide;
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
use UnitEnum;

class HeroSlideResource extends Resource
{
    use HasContentTableControls;
    use HasOrderActions;

    protected static ?string $model = HeroSlide::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|UnitEnum|null $navigationGroup = 'Homepage';

    protected static ?string $navigationLabel = 'Hero slides';

    protected static ?string $modelLabel = 'hero slide';

    protected static ?string $pluralModelLabel = 'hero slides';

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?int $navigationSort = 0;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Hero Text Content')
                    ->description('Configure the 4 text elements displayed on top of the hero background image.')
                    ->schema([
                        TextInput::make('eyebrow')
                            ->label('Eyebrow text')
                            ->placeholder('Industrial Supply & Distribution')
                            ->maxLength(255),
                        TextInput::make('title')
                            ->label('Headline')
                            ->placeholder('PT. Cahaya Sarange Jaya')
                            ->required()
                            ->maxLength(255),
                        Textarea::make('description')
                            ->label('Description')
                            ->placeholder('Safety equipment and industrial products to support your projects and operations.')
                            ->rows(3)
                            ->maxLength(500)
                            ->columnSpanFull(),
                        TextInput::make('cta_text')
                            ->label('Button text')
                            ->placeholder('Discover More')
                            ->maxLength(100),
                        TextInput::make('cta_url')
                            ->label('Button link target')
                            ->default('#about')
                            ->regex('/^(#|\/(?!\/)|https?:\/\/)/i')
                            ->maxLength(255)
                            ->helperText('Optional link when the button is clicked (for example #about, #partners, or /products).'),
                    ])
                    ->columns(2),
                Section::make('Hero Image')
                    ->schema([
                        FileUpload::make('image_path')
                            ->label('Background image')
                            ->image()
                            ->acceptedFileTypes(Media::RASTER_MIME_TYPES)
                            ->maxSize(5120)
                            ->imagePreviewHeight('220')
                            ->disk('public')
                            ->directory('images/hero')
                            ->visibility('public')
                            ->required()
                            ->helperText('Minimal resolusi: 1920 x 1080 px (rasio landscape 16:9) agar gambar tajam dan tidak pecah. Maksimal ukuran file 5 MB (JPG, PNG, atau WebP).'),
                        TextInput::make('image_alt')
                            ->label('Alt text')
                            ->maxLength(255)
                            ->helperText('Describes the background photo for accessibility.'),
                    ]),
                Section::make('Visibility & Order')
                    ->schema([
                        TextInput::make('position')
                            ->label('Order')
                            ->numeric()
                            ->required()
                            ->default(0)
                            ->helperText('Lower numbers appear first in the homepage slider.'),
                        Toggle::make('is_visible')
                            ->label('Visible on the website')
                            ->default(true),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->description('Manage homepage hero banner slides. Use the arrows or drag rows to change slide order.')
            ->recordTitleAttribute('title')
            ->columns([
                ImageColumn::make('image_path')
                    ->label('Image')
                    ->disk('public')
                    ->height(50),
                TextColumn::make('title')
                    ->label('Headline')
                    ->searchable()
                    ->limit(35),
                TextColumn::make('eyebrow')
                    ->label('Eyebrow')
                    ->limit(30)
                    ->placeholder('—'),
                TextColumn::make('cta_text')
                    ->label('Button')
                    ->placeholder('—'),
                IconColumn::make('is_visible')
                    ->label('Visible')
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
            'index' => ManageHeroSlides::route('/'),
        ];
    }
}
