<?php

use App\Enums\ArticleCategory;
use App\Enums\ProductSectionType;
use App\Models\Article;
use App\Models\Brand;
use App\Models\Client;
use App\Models\GalleryImage;
use App\Models\HeroSlide;
use App\Models\LegacyRedirect;
use App\Models\Product;
use App\Models\ShowcaseProduct;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Support\Facades\File;

it('exports cms content to seed-data files and re-imports them cleanly without touching users', function () {
    $exportDir = storage_path('framework/testing/export-seed-'.uniqid());

    try {
        $admin = User::factory()->create([
            'email' => 'superadmin-keep@example.test',
            'is_admin' => true,
            'is_super_admin' => true,
        ]);

        SiteSetting::current()->update([
            'company_name' => 'PT CSJ Exported',
            'whatsapp_number' => '6281234567890',
            'mission_items' => ['Fast delivery', 'Genuine parts'],
        ]);

        $brand = Brand::factory()->create([
            'slug' => 'bosch',
            'name' => 'Bosch',
            'headline' => 'Bosch Power Tools',
            'position' => 2,
            'is_visible' => true,
        ]);

        $hiddenBrand = Brand::factory()->create([
            'slug' => 'internal-only',
            'name' => 'Internal Only',
            'position' => 5,
            'is_visible' => false,
        ]);

        $product = Product::factory()->create([
            'brand_id' => $brand->id,
            'slug' => 'bosch-drill-18v',
            'name' => 'Bosch Drill 18V',
            'subtitle' => 'Heavy duty cordless',
            'excerpt' => 'Compact 18V cordless drill.',
            'description' => '<p>Reliable workshop drill.</p>',
            'card_image' => 'images/products/drill.png',
            'card_alt' => 'Bosch Drill 18V',
            'card_label' => 'Featured',
            'whatsapp_message' => 'Ask about Bosch Drill 18V',
            'position' => 4,
            'is_visible' => true,
        ]);

        $product->images()->create([
            'path' => 'images/products/drill-gallery.png',
            'alt' => 'Drill gallery angle',
            'position' => 0,
        ]);

        $section = $product->sections()->create([
            'title' => 'Product Specifications',
            'type' => ProductSectionType::Table,
            'position' => 0,
        ]);

        $section->rows()->create([
            'label' => 'Voltage',
            'value' => '18 V',
            'position' => 0,
        ]);

        $hiddenProduct = Product::factory()->create([
            'brand_id' => $hiddenBrand->id,
            'slug' => 'hidden-sample',
            'name' => 'Hidden Sample',
            'position' => 9,
            'is_visible' => false,
        ]);

        ShowcaseProduct::query()->create([
            'product_id' => $product->id,
            'position' => 1,
        ]);

        LegacyRedirect::query()->create([
            'from_path' => 'old-drill.html',
            'route_name' => 'products.show',
            'parameters' => ['brand' => 'bosch', 'product' => 'bosch-drill-18v'],
        ]);

        Article::factory()->create([
            'slug' => 'drill-guide',
            'category' => ArticleCategory::Equipment,
            'title' => 'Drill Buying Guide',
            'published_at' => '2026-11-28',
            'featured' => true,
            'is_published' => true,
            'body' => '<p>Guide body</p>',
        ]);

        Article::factory()->create([
            'slug' => 'draft-news',
            'category' => ArticleCategory::News,
            'title' => 'Draft News',
            'published_at' => '2026-11-29',
            'featured' => false,
            'is_published' => false,
            'body' => '<p>Draft body</p>',
        ]);

        Client::factory()->create([
            'name' => 'PT Partner Satu',
            'path' => 'images/clients/satu.png',
            'alt' => 'Partner Satu',
            'position' => 3,
            'is_visible' => true,
        ]);

        GalleryImage::factory()->create([
            'path' => 'images/gallery/site-1.jpg',
            'full_path' => 'images/gallery/site-1-full.jpg',
            'alt' => 'Site installation',
            'caption' => 'Workshop setup',
            'width' => 1200,
            'height' => 800,
            'position' => 2,
            'is_visible' => true,
        ]);

        HeroSlide::query()->create([
            'eyebrow' => 'Trusted Partner',
            'title' => 'Industrial Supply',
            'description' => 'Hero slide description.',
            'cta_text' => 'View Catalog',
            'cta_url' => '#partners',
            'image_path' => 'images/hero/slide-1.jpg',
            'image_alt' => 'Warehouse shelves',
            'width' => 1920,
            'height' => 1080,
            'shade' => 0.65,
            'position' => 2,
            'is_visible' => true,
        ]);

        $this->artisan('app:export', ['--dir' => $exportDir])
            ->assertExitCode(0);

        expect(is_file($exportDir.'/catalog.php'))->toBeTrue()
            ->and(is_file($exportDir.'/articles.php'))->toBeTrue()
            ->and(is_file($exportDir.'/home-media.php'))->toBeTrue()
            ->and(is_file($exportDir.'/site-settings.php'))->toBeTrue();

        $catalogContents = file_get_contents($exportDir.'/catalog.php');
        expect($catalogContents)->not->toContain('superadmin-keep@example.test');

        $this->artisan('app:import-catalog', ['--fresh' => true, '--dir' => $exportDir])
            ->assertExitCode(0);

        $restoredProduct = Product::query()->where('slug', 'bosch-drill-18v')->firstOrFail();

        expect(User::query()->where('email', 'superadmin-keep@example.test')->exists())->toBeTrue()
            ->and(SiteSetting::current()->company_name)->toBe('PT CSJ Exported')
            ->and(SiteSetting::current()->mission_items)->toBe(['Fast delivery', 'Genuine parts'])
            ->and(Brand::query()->where('slug', 'bosch')->firstOrFail()->position)->toBe(2)
            ->and((bool) Brand::query()->where('slug', 'internal-only')->firstOrFail()->is_visible)->toBeFalse()
            ->and($restoredProduct->card_label)->toBe('Featured')
            ->and($restoredProduct->position)->toBe(4)
            ->and($restoredProduct->is_showcase)->toBeTrue()
            ->and($restoredProduct->images)->toHaveCount(1)
            ->and($restoredProduct->sections->first()->rows->first()->value)->toBe('18 V')
            ->and(Product::query()->where('slug', 'hidden-sample')->firstOrFail()->is_visible)->toBeFalse()
            ->and(ShowcaseProduct::query()->count())->toBe(1)
            ->and(LegacyRedirect::query()->where('from_path', 'old-drill.html')->exists())->toBeTrue()
            ->and(Article::query()->where('slug', 'drill-guide')->firstOrFail()->is_published)->toBeTrue()
            ->and(Article::query()->where('slug', 'draft-news')->firstOrFail()->is_published)->toBeFalse()
            ->and(Client::query()->where('name', 'PT Partner Satu')->firstOrFail()->position)->toBe(3)
            ->and(GalleryImage::query()->where('path', 'images/gallery/site-1.jpg')->firstOrFail()->full_path)->toBe('images/gallery/site-1-full.jpg')
            ->and(HeroSlide::query()->where('title', 'Industrial Supply')->firstOrFail()->shade)->toBe(0.65);

        expect($hiddenProduct->slug)->toBe('hidden-sample')
            ->and($admin->email)->toBe('superadmin-keep@example.test');
    } finally {
        File::deleteDirectory($exportDir);
    }
});

it('supports app:export-all alias', function () {
    $exportDir = storage_path('framework/testing/export-alias-'.uniqid());

    try {
        SiteSetting::current();

        $this->artisan('app:export-all', ['--dir' => $exportDir])
            ->assertExitCode(0);

        expect(is_file($exportDir.'/site-settings.php'))->toBeTrue();
    } finally {
        File::deleteDirectory($exportDir);
    }
});
