<?php

namespace App\Filament\Resources\Articles;

use App\Enums\ArticleCategory;
use App\Filament\Concerns\HasAutoSlug;
use App\Filament\Concerns\HasContentTableControls;
use App\Filament\Resources\Articles\Pages\CreateArticle;
use App\Filament\Resources\Articles\Pages\EditArticle;
use App\Filament\Resources\Articles\Pages\ListArticles;
use App\Models\Article;
use App\Support\Media;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ArticleResource extends Resource
{
    use HasAutoSlug;
    use HasContentTableControls;

    protected static ?string $model = Article::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    protected static ?string $navigationLabel = 'Articles';

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'lg' => 3])
            ->components([
                Group::make([
                    Section::make('Article Content')
                        ->schema([
                            static::configureAutoSlugSource(
                                TextInput::make('title')
                                    ->required()
                                    ->maxLength(255)
                            ),
                            static::makeSlugInput('Used in the address, for example /articles/panduan-k3.'),
                            Textarea::make('lead')
                                ->rows(2)
                                ->label('Standfirst'),
                            Textarea::make('excerpt')
                                ->rows(2)
                                ->helperText('Shown on the article cards.'),
                            RichEditor::make('body')
                                ->required()
                                ->columnSpanFull(),
                            TextInput::make('cta_text')
                                ->label('Closing call to action text')
                                ->maxLength(255)
                                ->columnSpanFull(),
                        ]),
                    Section::make('Media')
                        ->schema([
                            FileUpload::make('card_image')
                                ->label('Card image')
                                ->image()
                                ->acceptedFileTypes(Media::RASTER_MIME_TYPES)
                                ->maxSize(5120)
                                ->imagePreviewHeight('200')
                                ->disk('public')
                                ->directory('images/articles')
                                ->visibility('public'),
                            TextInput::make('card_alt')
                                ->label('Card alt text')
                                ->maxLength(255),
                            FileUpload::make('hero_image')
                                ->label('Hero image')
                                ->image()
                                ->acceptedFileTypes(Media::RASTER_MIME_TYPES)
                                ->maxSize(5120)
                                ->imagePreviewHeight('200')
                                ->disk('public')
                                ->directory('images/articles')
                                ->visibility('public'),
                            TextInput::make('hero_alt')
                                ->label('Hero alt text')
                                ->maxLength(255),
                        ]),
                ])->columnSpan(['lg' => 2]),
                Group::make([
                    Section::make('Publishing')
                        ->description('The 3 most recent published articles are automatically shown on the homepage (maximum 3). No manual featuring is needed.')
                        ->schema([
                            Select::make('category')
                                ->options(collect(ArticleCategory::cases())->mapWithKeys(
                                    fn (ArticleCategory $category) => [$category->value => $category->label()]
                                )->all())
                                ->required()
                                ->native(false),
                            DateTimePicker::make('published_at')
                                ->label('Published at')
                                ->seconds(false),
                            TextInput::make('reading_time')
                                ->placeholder('5 min read')
                                ->maxLength(255),
                            Toggle::make('is_published')
                                ->label('Published')
                                ->default(true),
                        ]),
                    Section::make('SEO')
                        ->schema([
                            TextInput::make('seo_title')
                                ->label('Meta title')
                                ->maxLength(255),
                        ]),
                ])->columnSpan(['lg' => 1]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->description('The 3 most recent published articles are automatically shown on the homepage (maximum 3).')
            ->recordTitleAttribute('title')
            ->columns([
                ImageColumn::make('card_image')
                    ->label('Image')
                    ->disk('public')
                    ->height(40),
                TextColumn::make('title')
                    ->searchable()
                    ->sortable()
                    ->limit(40),
                TextColumn::make('category')
                    ->badge()
                    ->formatStateUsing(fn (ArticleCategory $state): string => $state->label()),
                TextColumn::make('published_at')
                    ->date()
                    ->sortable(),
                IconColumn::make('is_published')
                    ->label('Live')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->options(collect(ArticleCategory::cases())->mapWithKeys(
                        fn (ArticleCategory $category) => [$category->value => $category->label()]
                    )->all()),
                TernaryFilter::make('is_published')->label('Live'),
                TrashedFilter::make(),
            ])
            ->defaultSort('published_at', 'desc')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
                RestoreAction::make(),
                ForceDeleteAction::make(),
            ])
            ->toolbarActions(static::makeContentBulkActionGroup(
                'is_published',
                'Publish selected',
                'Unpublish selected',
            ));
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
            'index' => ListArticles::route('/'),
            'create' => CreateArticle::route('/create'),
            'edit' => EditArticle::route('/{record}/edit'),
        ];
    }
}
