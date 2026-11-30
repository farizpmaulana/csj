<?php

namespace App\Console\Commands;

use App\Enums\ArticleCategory;
use App\Enums\ProductSectionType;
use App\Models\Article;
use App\Models\Brand;
use App\Models\Client;
use App\Models\GalleryImage;
use App\Models\HeroSlide;
use App\Models\LegacyRedirect;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductSection;
use App\Models\ProductSectionRow;
use App\Models\ShowcaseProduct;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class ExportSeedDataCommand extends Command
{
    protected $signature = 'app:export
                            {--dir= : Target directory for exported seed files (defaults to database/seed-data)}';

    protected $description = 'Export current CMS content from the database into database/seed-data/*.php';

    /**
     * @var list<string>
     */
    protected $aliases = ['app:export-all'];

    public function handle(): int
    {
        $targetDir = rtrim((string) ($this->option('dir') ?: database_path('seed-data')), '/\\');
        File::ensureDirectoryExists($targetDir);

        $catalog = $this->buildCatalogData();
        $articles = $this->buildArticlesData();
        $homeMedia = $this->buildHomeMediaData();

        $this->writePhpFile($targetDir.DIRECTORY_SEPARATOR.'catalog.php', $catalog);
        $this->writePhpFile($targetDir.DIRECTORY_SEPARATOR.'articles.php', $articles);
        $this->writePhpFile($targetDir.DIRECTORY_SEPARATOR.'home-media.php', $homeMedia);

        $settingsStatus = $this->call('app:export-site-settings', ['--dir' => $targetDir]);

        if ($settingsStatus !== self::SUCCESS) {
            return self::FAILURE;
        }

        $this->newLine();
        $this->components->info("CMS seed data exported to [{$targetDir}].");

        $this->table(
            ['File', 'Summary'],
            [
                ['catalog.php', sprintf('%d brands, %d products, %d showcase, %d redirects', count($catalog['brands']), count($catalog['products']), count($catalog['showcase']), count($catalog['legacy']))],
                ['articles.php', sprintf('%d articles', count($articles))],
                ['home-media.php', sprintf('%d clients, %d gallery images, %d hero slides', count($homeMedia['clients']), count($homeMedia['gallery']), count($homeMedia['hero_slides']))],
                ['site-settings.php', '1 site settings record'],
            ]
        );

        return self::SUCCESS;
    }

    /**
     * @return array{brands: array<string, mixed>, products: array<string, mixed>, legacy: array<string, mixed>, showcase: list<string>}
     */
    protected function buildCatalogData(): array
    {
        $brands = Brand::query()
            ->ordered()
            ->with(['products' => fn ($query) => $query->orderBy('position')->orderBy('name')])
            ->get();

        $brandEntries = [];

        foreach ($brands as $brand) {
            $brandEntries[$brand->slug] = [
                'name' => $brand->name,
                'headline' => $brand->headline,
                'intro' => $brand->intro,
                'seo_title' => $brand->seo_title,
                'card_image' => $brand->card_image,
                'card_alt' => $brand->card_alt,
                'position' => (int) $brand->position,
                'is_visible' => (bool) $brand->is_visible,
                'categories' => [
                    [
                        'name' => $brand->name,
                        'products' => $brand->products
                            ->map(fn (Product $product): array => [
                                'slug' => $product->slug,
                                'label' => $product->card_label,
                                'title' => $product->name,
                                'excerpt' => $product->excerpt,
                                'image' => $product->card_image,
                                'alt' => $product->card_alt,
                                'position' => (int) $product->position,
                            ])
                            ->values()
                            ->all(),
                    ],
                ],
            ];
        }

        $products = Product::query()
            ->with(['brand', 'images', 'sections.rows'])
            ->orderBy('position')
            ->orderBy('name')
            ->get();

        $productEntries = [];

        foreach ($products as $product) {
            if (! $product->brand) {
                continue;
            }

            $productEntries[$product->slug] = [
                'brand' => $product->brand->slug,
                'name' => $product->name,
                'subtitle' => $product->subtitle,
                'seo_title' => $product->seo_title,
                'excerpt' => $product->excerpt,
                'card_image' => $product->card_image,
                'card_alt' => $product->card_alt,
                'description' => $product->description,
                'gallery' => $product->images
                    ->map(fn (ProductImage $image): array => [
                        'src' => $image->path,
                        'alt' => $image->alt,
                    ])
                    ->values()
                    ->all(),
                'sections' => $product->sections
                    ->map(fn (ProductSection $section): array => [
                        'title' => $section->title,
                        'type' => $section->type instanceof ProductSectionType ? $section->type->value : (string) $section->type,
                        'rows' => $section->rows
                            ->map(fn (ProductSectionRow $row): array => [
                                'label' => $row->label,
                                'value' => $row->value,
                            ])
                            ->values()
                            ->all(),
                    ])
                    ->values()
                    ->all(),
                'whatsapp' => $product->whatsapp_message,
                'is_showcase' => (bool) $product->is_showcase,
                'showcase_position' => (int) $product->showcase_position,
                'position' => (int) $product->position,
                'is_visible' => (bool) $product->is_visible,
            ];
        }

        $legacyEntries = [];
        $redirects = LegacyRedirect::query()->orderBy('from_path')->get();

        foreach ($redirects as $redirect) {
            $legacyEntries[$redirect->from_path] = [
                'route' => $redirect->route_name,
                'parameters' => $redirect->parameters ?? [],
            ];
        }

        $showcaseSlugs = ShowcaseProduct::query()
            ->with('product')
            ->orderBy('position')
            ->orderBy('id')
            ->get()
            ->map(fn (ShowcaseProduct $item): ?string => $item->product?->slug)
            ->filter()
            ->values()
            ->all();

        return [
            'brands' => $brandEntries,
            'products' => $productEntries,
            'legacy' => $legacyEntries,
            'showcase' => $showcaseSlugs,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildArticlesData(): array
    {
        $articles = Article::query()->newestFirst()->get();
        $entries = [];

        foreach ($articles as $article) {
            $entries[$article->slug] = [
                'category' => $article->category instanceof ArticleCategory ? $article->category->value : (string) $article->category,
                'category_label' => $article->category_label,
                'published_at' => $article->published_at?->format('Y-m-d'),
                'published_label' => $article->published_label,
                'reading_time' => $article->reading_time,
                'title' => $article->title,
                'seo_title' => $article->seo_title,
                'lead' => $article->lead,
                'excerpt' => $article->excerpt,
                'featured' => (bool) $article->featured,
                'is_published' => (bool) $article->is_published,
                'card_image' => $article->card_image,
                'card_alt' => $article->card_alt,
                'hero_image' => $article->hero_image,
                'hero_alt' => $article->hero_alt,
                'cta_text' => $article->cta_text,
                'body' => $article->body,
            ];
        }

        return $entries;
    }

    /**
     * @return array{clients: list<array<string, mixed>>, gallery: list<array<string, mixed>>, hero_slides: list<array<string, mixed>>}
     */
    protected function buildHomeMediaData(): array
    {
        $clients = Client::query()
            ->ordered()
            ->get()
            ->map(fn (Client $client): array => [
                'name' => $client->name,
                'path' => $client->path,
                'alt' => $client->alt,
                'variants' => $client->variants,
                'position' => (int) $client->position,
                'is_visible' => (bool) $client->is_visible,
            ])
            ->values()
            ->all();

        $gallery = GalleryImage::query()
            ->ordered()
            ->get()
            ->map(fn (GalleryImage $image): array => [
                'path' => $image->path,
                'alt' => $image->alt,
                'caption' => $image->caption,
                'full' => $image->full_path,
                'width' => $image->width,
                'height' => $image->height,
                'variants' => $image->variants,
                'position' => (int) $image->position,
                'is_visible' => (bool) $image->is_visible,
            ])
            ->values()
            ->all();

        $heroSlides = HeroSlide::query()
            ->ordered()
            ->get()
            ->map(fn (HeroSlide $slide): array => [
                'eyebrow' => $slide->eyebrow,
                'title' => $slide->title,
                'description' => $slide->description,
                'cta_text' => $slide->cta_text,
                'cta_url' => $slide->cta_url,
                'image_path' => $slide->image_path,
                'image_alt' => $slide->image_alt,
                'width' => $slide->width,
                'height' => $slide->height,
                'shade' => (float) $slide->shade,
                'variants' => $slide->variants,
                'position' => (int) $slide->position,
                'is_visible' => (bool) $slide->is_visible,
            ])
            ->values()
            ->all();

        return [
            'clients' => $clients,
            'gallery' => $gallery,
            'hero_slides' => $heroSlides,
        ];
    }

    /**
     * @param  array<mixed>  $data
     */
    protected function writePhpFile(string $path, array $data): void
    {
        $content = "<?php\n\ndeclare(strict_types=1);\n\nreturn ".var_export($data, true).";\n";

        file_put_contents($path, $content);
    }
}
