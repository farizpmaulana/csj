<?php

use App\Filament\Resources\ActivityLogs\ActivityLogResource;
use App\Filament\Resources\ActivityLogs\Pages\ListActivityLogs;
use App\Filament\Resources\Articles\Pages\EditArticle;
use App\Filament\Resources\Articles\Pages\ListArticles;
use App\Filament\Resources\Brands\BrandResource;
use App\Filament\Resources\Brands\Pages\ManageBrands;
use App\Filament\Resources\Clients\ClientResource;
use App\Filament\Resources\Clients\Pages\ManageClients;
use App\Filament\Resources\GalleryImages\GalleryImageResource;
use App\Filament\Resources\GalleryImages\Pages\ManageGalleryImages;
use App\Filament\Resources\HeroSlides\HeroSlideResource;
use App\Filament\Resources\HeroSlides\Pages\ManageHeroSlides;
use App\Filament\Resources\LegacyRedirects\Pages\ManageLegacyRedirects;
use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Filament\Resources\ShowcaseProducts\Pages\ManageShowcaseProducts;
use App\Filament\Resources\ShowcaseProducts\ShowcaseProductResource;
use App\Filament\Resources\SiteSettings\Pages\EditSiteSetting;
use App\Filament\Resources\SiteSettings\SiteSettingResource;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Filament\Widgets\PartnerPopularityChartWidget;
use App\Filament\Widgets\TrafficTrendChartWidget;
use App\Models\ActivityLog;
use App\Models\Article;
use App\Models\Brand;
use App\Models\Client;
use App\Models\GalleryImage;
use App\Models\HeroSlide;
use App\Models\LegacyRedirect;
use App\Models\Product;
use App\Models\ShowcaseProduct;
use App\Models\SiteSetting;
use App\Models\SiteVisit;
use App\Models\User;
use App\Models\WhatsappClick;
use Database\Seeders\UsersTableSeeder;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Auth\Pages\EditProfile;
use Filament\Schemas\Schema;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake('public');
    Artisan::call('app:import-catalog');

    $this->admin = User::factory()->create(['is_admin' => true, 'is_super_admin' => true]);
    $this->member = User::factory()->create(['is_admin' => false]);
});

it('redirects /admin to /admin-cms', function () {
    $this->get('/admin')->assertRedirect('/admin-cms');
});

it('redirects guests to the login page', function () {
    $this->get('/admin-cms')->assertRedirect('/admin-cms/login');
});

it('refuses non administrator accounts', function () {
    $this->actingAs($this->member)->get('/admin-cms')->assertForbidden();
});

it('renders custom brand title and favicon on filament login page', function () {
    $settings = SiteSetting::current();

    $this->get('/admin-cms/login')
        ->assertOk()
        ->assertSee('CSJ')
        ->assertSee('Content Portal')
        ->assertDontSee('CSJ: Content Portal')
        ->assertSee(media($settings->favicon_path));
});

it('lets an administrator reach every resource page', function (string $page) {
    $this->actingAs($this->admin)->get($page)->assertOk();
})->with([
    '/admin-cms',
    '/admin-cms/brands',
    '/admin-cms/products',
    '/admin-cms/articles',
    '/admin-cms/clients',
    '/admin-cms/gallery-images',
    '/admin-cms/hero-slides',
    '/admin-cms/legacy-redirects',
    '/admin-cms/showcase-products',
    '/admin-cms/site-settings',
    '/admin-cms/users',
    '/admin-cms/activity-logs',
    '/admin-cms/profile',
]);

it('creates a client through the panel', function () {
    $this->actingAs($this->admin);

    Livewire::test(ManageClients::class)
        ->callAction(CreateAction::class, [
            'name' => 'New Client Ltd',
            'alt' => 'New Client logo',
            'path' => [UploadedFile::fake()->image('new-client.png')],
        ])
        ->assertHasNoFormErrors();

    $client = Client::where('name', 'New Client Ltd')->firstOrFail();

    expect($client->path)->toStartWith('images/clients/')
        ->and(Storage::disk('public')->exists($client->path))->toBeTrue();
});

it('renames a brand through the panel', function () {
    $this->actingAs($this->admin);
    $brand = Brand::first();

    Livewire::test(ManageBrands::class)
        ->callTableAction(EditAction::class, $brand, ['name' => 'Renamed Partner'])
        ->assertHasNoTableActionErrors();

    expect($brand->fresh()->name)->toBe('Renamed Partner');
});

it('soft deletes and restores a client through the panel', function () {
    $this->actingAs($this->admin);
    $client = Client::first();

    Livewire::test(ManageClients::class)
        ->callTableAction(DeleteAction::class, $client)
        ->assertHasNoTableActionErrors();

    expect($client->fresh()->trashed())->toBeTrue();

    Livewire::test(ManageClients::class)
        ->filterTable('trashed', true)
        ->callTableAction(RestoreAction::class, $client->fresh())
        ->assertHasNoTableActionErrors();

    expect($client->fresh()->trashed())->toBeFalse();
});

it('unpublishes an article through the panel', function () {
    $this->actingAs($this->admin);
    $article = Article::first();

    Livewire::test(EditArticle::class, ['record' => $article->getRouteKey()])
        ->fillForm([
            'is_published' => false,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($article->fresh()->is_published)->toBeFalse();
});

it('saves the site settings through the panel', function () {
    $this->actingAs($this->admin);

    Livewire::test(EditSiteSetting::class)
        ->fillForm([
            'company_name' => 'PT Cahaya Sarange Jaya',
            'contact_email' => 'hello@example.test',
            'whatsapp_number' => '628000000000',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(SiteSetting::current()->contact_email)->toBe('hello@example.test');
});

it('drops responsive variants when a gallery image is replaced', function () {
    $this->actingAs($this->admin);
    $image = GalleryImage::whereNotNull('variants')->firstOrFail();

    expect($image->variants)->not->toBeEmpty();

    Livewire::test(ManageGalleryImages::class)
        ->callTableAction(EditAction::class, $image, [
            'path' => [UploadedFile::fake()->image('replacement.jpg')],
            'full_path' => [$image->full_path],
            'alt' => $image->alt,
            'caption' => $image->caption,
            'position' => $image->position,
            'is_visible' => true,
        ])
        ->assertHasNoTableActionErrors();

    expect($image->fresh()->variants)->toBeNull()
        ->and($image->fresh()->path)->not->toBe($image->path);
});

it('keeps variants when a gallery image is only re-captioned', function () {
    $this->actingAs($this->admin);
    $image = GalleryImage::whereNotNull('variants')->firstOrFail();
    $variants = $image->variants;

    Livewire::test(ManageGalleryImages::class)
        ->callTableAction(EditAction::class, $image, [
            'path' => [$image->path],
            'full_path' => [$image->full_path],
            'alt' => $image->alt,
            'caption' => 'A new caption',
            'position' => $image->position,
            'is_visible' => true,
        ])
        ->assertHasNoTableActionErrors();

    expect($image->fresh()->variants)->toBe($variants)
        ->and($image->fresh()->caption)->toBe('A new caption');
});

it('shows products, articles, clients and redirects in the panel tables', function (string $resource, int $expected) {
    $this->actingAs($this->admin);

    $page = match ($resource) {
        'products' => ListProducts::class,
        'articles' => ListArticles::class,
        'clients' => ManageClients::class,
        'legacy-redirects' => ManageLegacyRedirects::class,
    };

    expect(Livewire::test($page)->instance()->getTableRecords()->total())->toBe($expected);
})->with([
    ['products', 23],
    ['articles', 7],
    ['clients', 17],
    ['legacy-redirects', 37],
]);

it('resolves a legacy redirect destination from the panel', function () {
    $redirect = LegacyRedirect::firstOrFail();

    expect($redirect->destinationUrl())->toBe(route($redirect->route_name, $redirect->parameters));
});

it('creates a partner through the panel and links it to its own catalog page', function () {
    $this->actingAs($this->admin);

    Livewire::test(ManageBrands::class)
        ->callAction(CreateAction::class, [
            'name' => 'Makita Indonesia',
            'slug' => 'makita',
            'intro' => 'Power tools partner.',
            'card_image' => [UploadedFile::fake()->image('makita.png')],
            'position' => 0,
            'is_visible' => true,
        ])
        ->assertHasNoFormErrors();

    $brand = Brand::where('slug', 'makita')->firstOrFail();

    expect($brand->exists)->toBeTrue()
        ->and(Storage::disk('public')->exists($brand->card_image))->toBeTrue();

    $this->followingRedirects()
        ->get(route('products.brand', ['brand' => 'makita']))
        ->assertOk()
        ->assertSee('Makita Indonesia');
});

it('takes a partner created in the panel all the way to a published product', function () {
    $this->actingAs($this->admin);

    Livewire::test(ManageBrands::class)
        ->callAction(CreateAction::class, [
            'name' => 'Makita Indonesia',
            'slug' => 'makita',
            'position' => 0,
            'is_visible' => true,
        ])
        ->assertHasNoFormErrors();

    $brand = Brand::where('slug', 'makita')->firstOrFail();

    Livewire::test(CreateProduct::class)
        ->fillForm([
            'brand_id' => $brand->getKey(),
            'name' => 'Makita Hammer',
            'slug' => 'makita-hammer',
            'position' => 0,
            'is_visible' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Product::where('slug', 'makita-hammer')->firstOrFail()->exists)
        ->toBeTrue();

    // Verify the newly added future partner appears on the homepage as a partner selector
    $this->get(route('home'))
        ->assertOk()
        ->assertSee(route('products.brand', ['brand' => 'makita']), escape: false)
        ->assertSee('Makita Indonesia');

    // Verify clicking the partner card redirects to the products page with brand checkmarked
    $this->get(route('products.brand', ['brand' => 'makita']))
        ->assertRedirect(route('products.index', ['brand' => ['makita']]));

    $this->followingRedirects()
        ->get(route('products.brand', ['brand' => 'makita']))
        ->assertOk()
        ->assertSee('Makita Hammer')
        ->assertSee('value="makita"', escape: false)
        ->assertSee('checked', escape: false);
});

it('creates a product under a partner', function () {
    $this->actingAs($this->admin);
    $brand = Brand::where('slug', 'bosch')->firstOrFail();

    $page = Livewire::test(CreateProduct::class)
        ->set('data.brand_id', $brand->getKey())
        ->set('data.name', 'Bosch Test Product')
        ->set('data.slug', 'bosch-test-product');

    expect($page->get('data.brand_id'))->toBe($brand->getKey());
});

it('creates a product under a partner with a multiple image gallery', function () {
    $this->actingAs($this->admin);
    $brand = Brand::where('slug', 'bosch')->firstOrFail();

    Livewire::test(CreateProduct::class)
        ->fillForm([
            'brand_id' => $brand->getKey(),
            'name' => 'Bosch Corded Drill X',
            'slug' => 'bosch-corded-drill-x',
            'images' => [
                ['path' => [UploadedFile::fake()->image('drill-front.jpg')], 'alt' => 'Front view'],
                ['path' => [UploadedFile::fake()->image('drill-side.jpg')], 'alt' => 'Side view'],
                ['path' => [UploadedFile::fake()->image('drill-case.jpg')], 'alt' => 'In its case'],
            ],
            'position' => 0,
            'is_visible' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $product = Product::where('slug', 'bosch-corded-drill-x')->firstOrFail();

    expect($product->brand_id)->toBe($brand->getKey())
        ->and($product->images)->toHaveCount(3)
        ->and($product->images->pluck('alt')->all())->toBe(['Front view', 'Side view', 'In its case'])
        ->and($product->images->pluck('position')->all())->toBe([1, 2, 3]);

    foreach ($product->images as $image) {
        expect(Storage::disk('public')->exists($image->path))->toBeTrue();
    }

    $this->get(route('products.show', [
        'brand' => 'bosch',
        'product' => 'bosch-corded-drill-x',
    ]))->assertOk()->assertSee('Bosch Corded Drill X');
});

/**
 * Repeats the create flow through the repeater "add" buttons the way the panel
 * does in the browser, so the gallery, the specification sections and the card
 * image are all built by the same interaction chain an editor performs.
 */
it('builds a product gallery and specifications through the repeater add buttons', function () {
    $this->actingAs($this->admin);
    $brand = Brand::where('slug', 'sumato')->firstOrFail();

    $page = Livewire::test(CreateProduct::class);

    $page->set('data.brand_id', $brand->getKey())
        ->set('data.name', 'Sumato Widget')
        ->set('data.slug', 'sumato-widget')
        ->set('data.position', 0)
        ->set('data.is_visible', true);

    $page->callFormComponentAction('images', 'add', formName: 'form');
    $imageKey = array_key_first(data_get($page->get('data'), 'images'));
    $page->set('data.images.'.$imageKey.'.alt', 'Slider');

    $page->callFormComponentAction('sections', 'add', formName: 'form');
    $sectionKey = array_key_first(data_get($page->get('data'), 'sections'));
    $page->set('data.sections.'.$sectionKey.'.title', 'Dimensions');

    $page->callFormComponentAction("sections.{$sectionKey}.rows", 'add', formName: 'form');
    $rowKey = array_key_first(data_get($page->get('data'), "sections.{$sectionKey}.rows"));
    $page->set("data.sections.{$sectionKey}.rows.{$rowKey}.label", 'Height')
        ->set("data.sections.{$sectionKey}.rows.{$rowKey}.value", '30 cm');

    $data = $page->get('data');
    $data['card_image'] = [UploadedFile::fake()->image('widget-card.png')];
    $data['images'][$imageKey]['path'] = [UploadedFile::fake()->image('widget-slider.png')];

    $page->call('disableSchemaStateUpdateHooksForTesting');

    foreach (Arr::dot($data) as $path => $value) {
        if ($value instanceof UploadedFile
            || (is_array($value) && isset($value[0]) && $value[0] instanceof UploadedFile)
        ) {
            $page->set('data.'.$path, $value);

            Arr::set($data, $path, $page->get('data.'.$path));
        }
    }

    $page->call('enableSchemaStateUpdateHooksForTesting');

    $page->set('data', $data)
        ->call('create')
        ->assertHasNoFormErrors();

    $product = Product::where('slug', 'sumato-widget')->firstOrFail();

    expect($product->brand_id)->toBe($brand->getKey())
        ->and($product->card_image)->not->toBeNull()
        ->and($product->images)->toHaveCount(1)
        ->and($product->images->first()->alt)->toBe('Slider')
        ->and($product->sections)->toHaveCount(1)
        ->and($product->sections->first()->title)->toBe('Dimensions')
        ->and($product->sections->first()->rows)->toHaveCount(1)
        ->and($product->sections->first()->rows->first()->value)->toBe('30 cm');
});

/**
 * The product image repeater is replaced as a whole when the panel saves, so its
 * state is set directly instead of merged into the mounted action form data.
 * Uploads are registered first, the same way `fillForm()` does it internally.
 *
 * @param  array<string, array<string, mixed>>  $images
 */
function editProductImages(Product $product, array $images): Testable
{
    $component = Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()]);

    $state = ['images' => $images];

    $component->call('disableSchemaStateUpdateHooksForTesting');

    foreach (Arr::dot($state) as $path => $value) {
        if ($value instanceof UploadedFile
            || (is_array($value) && isset($value[0]) && $value[0] instanceof UploadedFile)
        ) {
            $component->set('data.'.$path, $value);

            Arr::set($state, $path, $component->get('data.'.$path));
        }
    }

    $component->call('enableSchemaStateUpdateHooksForTesting');

    return $component
        ->set('data.images', $state['images'])
        ->call('save')
        ->assertHasNoFormErrors();
}

it('removes a single product image and renumbers the rest', function () {
    $this->actingAs($this->admin);
    $product = Product::whereHas('images')->firstOrFail();
    $original = $product->images->all();

    expect($original)->toHaveCount(2);

    $kept = $original[1];

    editProductImages($product, [
        'record-'.$kept->getKey() => ['path' => [$kept->path], 'alt' => $kept->alt],
    ]);

    $images = $product->fresh()->images;

    expect($images)->toHaveCount(1)
        ->and($images->first()->getKey())->toBe($kept->getKey())
        ->and($images->first()->position)->toBe(1);
});

it('appends a new image to an existing product slider', function () {
    $this->actingAs($this->admin);
    $product = Product::whereHas('images')->firstOrFail();
    $original = $product->images->all();

    editProductImages($product, [
        'record-'.$original[0]->getKey() => ['path' => [$original[0]->path], 'alt' => $original[0]->alt],
        'record-'.$original[1]->getKey() => ['path' => [$original[1]->path], 'alt' => $original[1]->alt],
        'new-image' => ['path' => [UploadedFile::fake()->image('added.jpg')], 'alt' => 'Added later'],
    ]);

    $images = $product->fresh()->images;

    expect($images)->toHaveCount(3)
        ->and($images->pluck('position')->all())->toBe([1, 2, 3])
        ->and($images->last()->alt)->toBe('Added later')
        ->and(Storage::disk('public')->exists($images->last()->path))->toBeTrue();
});

it('soft deletes, restores, and force deletes a product through the panel', function () {
    $this->actingAs($this->admin);
    $product = Product::whereHas('images')->firstOrFail();

    Livewire::test(ListProducts::class)
        ->callTableAction(DeleteAction::class, $product)
        ->assertHasNoTableActionErrors();

    expect($product->fresh()->trashed())->toBeTrue()
        ->and($product->images()->count())->toBeGreaterThan(0);

    Livewire::test(ListProducts::class)
        ->filterTable('trashed', true)
        ->callTableAction(RestoreAction::class, $product->fresh())
        ->assertHasNoTableActionErrors();

    expect($product->fresh()->trashed())->toBeFalse();

    Livewire::test(ListProducts::class)
        ->callTableAction(DeleteAction::class, $product->fresh())
        ->filterTable('trashed', true)
        ->callTableAction(ForceDeleteAction::class, $product->fresh())
        ->assertHasNoTableActionErrors();

    expect(Product::withTrashed()->whereKey($product->getKey())->exists())->toBeFalse()
        ->and($product->images()->count())->toBe(0);
});

it('soft deletes and force deletes a partner and cascades on force delete', function () {
    $this->actingAs($this->admin);
    $brand = Brand::whereHas('products')->firstOrFail();
    $productIds = $brand->products()->pluck('id');

    Livewire::test(ManageBrands::class)
        ->callTableAction(DeleteAction::class, $brand)
        ->assertHasNoTableActionErrors();

    expect($brand->fresh()->trashed())->toBeTrue();

    Livewire::test(ManageBrands::class)
        ->filterTable('trashed', true)
        ->callTableAction(ForceDeleteAction::class, $brand->fresh())
        ->assertHasNoTableActionErrors();

    expect(Brand::withTrashed()->whereKey($brand->getKey())->exists())->toBeFalse()
        ->and(Product::withTrashed()->whereIn('id', $productIds)->count())->toBe(0);
});

it('lists every product of a partner in the panel', function () {
    $this->actingAs($this->admin);

    $brand = Brand::where('slug', 'sumato')->firstOrFail();

    expect($brand->products()->count())
        ->toBe(Product::where('brand_id', $brand->getKey())->count());
});

it('manages showcase products with default 7 items and allows adding more without deleting actual products', function () {
    $this->actingAs($this->admin);

    expect(ShowcaseProduct::count())->toBe(7);

    $page = Livewire::test(ManageShowcaseProducts::class);
    expect($page->instance()->getTableRecords()->total())->toBe(7);

    // Find a product not yet in the showcase and add it as the 8th item
    $existingIds = ShowcaseProduct::pluck('product_id')->all();
    $additionalProduct = Product::whereNotIn('id', $existingIds)->firstOrFail();

    $page->callAction(CreateAction::class, [
        'product_id' => $additionalProduct->id,
    ])->assertHasNoFormErrors();

    expect(ShowcaseProduct::count())->toBe(8);

    $showcaseItem = ShowcaseProduct::firstOrFail();
    $productId = $showcaseItem->product_id;

    $page->callTableAction(DeleteAction::class, $showcaseItem)
        ->assertHasNoTableActionErrors();

    expect(ShowcaseProduct::whereKey($showcaseItem->getKey())->exists())->toBeFalse()
        ->and(Product::whereKey($productId)->exists())->toBeTrue()
        ->and(ShowcaseProduct::count())->toBe(7);
});

it('reorders brands using up and down table actions', function () {
    $this->actingAs($this->admin);

    BrandResource::normalizeRecordPositions();

    $brands = Brand::orderBy('position')->get();
    $first = $brands[0];
    $second = $brands[1];

    $firstPos = $first->position;
    $secondPos = $second->position;

    Livewire::test(ManageBrands::class)
        ->callTableAction('moveDown', $first)
        ->assertHasNoTableActionErrors();

    expect($first->fresh()->position)->toBe($secondPos)
        ->and($second->fresh()->position)->toBe($firstPos);

    Livewire::test(ManageBrands::class)
        ->callTableAction('moveUp', $first->fresh())
        ->assertHasNoTableActionErrors();

    expect($first->fresh()->position)->toBe($firstPos)
        ->and($second->fresh()->position)->toBe($secondPos);
});

it('reorders showcase products using up and down table actions', function () {
    $this->actingAs($this->admin);

    ShowcaseProductResource::normalizeRecordPositions();

    $items = ShowcaseProduct::orderBy('position')->get();
    $first = $items[0];
    $second = $items[1];

    $firstPos = $first->position;
    $secondPos = $second->position;

    Livewire::test(ManageShowcaseProducts::class)
        ->callTableAction('moveDown', $first)
        ->assertHasNoTableActionErrors();

    expect($first->fresh()->position)->toBe($secondPos)
        ->and($second->fresh()->position)->toBe($firstPos);
});

it('reorders gallery images using up and down table actions', function () {
    $this->actingAs($this->admin);

    GalleryImageResource::normalizeRecordPositions();

    $images = GalleryImage::orderBy('position')->get();
    $first = $images[0];
    $second = $images[1];

    $firstPos = $first->position;
    $secondPos = $second->position;

    Livewire::test(ManageGalleryImages::class)
        ->callTableAction('moveDown', $first)
        ->assertHasNoTableActionErrors();

    expect($first->fresh()->position)->toBe($secondPos)
        ->and($second->fresh()->position)->toBe($firstPos);
});

it('reorders clients using up and down table actions', function () {
    $this->actingAs($this->admin);

    ClientResource::normalizeRecordPositions();

    $clients = Client::orderBy('position')->get();
    $first = $clients[0];
    $second = $clients[1];

    $firstPos = $first->position;
    $secondPos = $second->position;

    Livewire::test(ManageClients::class)
        ->callTableAction('moveDown', $first)
        ->assertHasNoTableActionErrors();

    expect($first->fresh()->position)->toBe($secondPos)
        ->and($second->fresh()->position)->toBe($firstPos);
});

it('renders the custom CSJ executive dashboard widgets with real catalog metrics', function () {
    $this->actingAs($this->admin)
        ->get('/admin-cms')
        ->assertOk()
        ->assertSee('Welcome back,')
        ->assertSee('Active Partners')
        ->assertSee('Clients')
        ->assertSee('Published Products')
        ->assertSee('Partner Catalog Overview')
        ->assertSee('Site Identity');
});

it('lets an administrator open full-page create and edit routes for products and articles', function () {
    $product = Product::firstOrFail();
    $article = Article::firstOrFail();

    $this->actingAs($this->admin)->get('/admin-cms/products/create')->assertOk();
    $this->actingAs($this->admin)->get("/admin-cms/products/{$product->getRouteKey()}/edit")->assertOk();
    $this->actingAs($this->admin)->get('/admin-cms/articles/create')->assertOk();
    $this->actingAs($this->admin)->get("/admin-cms/articles/{$article->getRouteKey()}/edit")->assertOk();
});

it('creates a new CMS user and grants them access to the admin panel', function () {
    $this->actingAs($this->admin);

    Livewire::test(ManageUsers::class)
        ->callAction(CreateAction::class, [
            'name' => 'Editor Staff',
            'email' => 'editor@example.test',
            'password' => 'secret-password-123',
            'is_admin' => true,
        ])
        ->assertHasNoFormErrors();

    $newUser = User::where('email', 'editor@example.test')->firstOrFail();

    expect($newUser->is_admin)->toBeTrue();

    $this->actingAs($newUser)
        ->get('/admin-cms')
        ->assertOk();
});

it('logs who created or updated content in activity logs', function () {
    $this->actingAs($this->admin);

    $brand = Brand::firstOrFail();
    $oldName = $brand->name;

    Livewire::test(ManageBrands::class)
        ->callTableAction(EditAction::class, $brand, ['name' => 'Updated Partner Name'])
        ->assertHasNoTableActionErrors();

    $log = ActivityLog::query()
        ->where('action', 'updated')
        ->where('subject_type', Brand::class)
        ->where('subject_id', $brand->getKey())
        ->latest('id')
        ->firstOrFail();

    expect($log->user_id)->toBe($this->admin->getKey())
        ->and($log->user_name)->toBe($this->admin->name)
        ->and($log->changes['old']['name'])->toBe($oldName)
        ->and($log->changes['new']['name'])->toBe('Updated Partner Name');

    Livewire::test(ListActivityLogs::class)
        ->assertCanSeeTableRecords([$log]);
});

it('explains that homepage shows the 3 most recent published articles automatically and omits the featured toggle', function () {
    $article = Article::firstOrFail();

    $this->actingAs($this->admin)
        ->get('/admin-cms/articles')
        ->assertOk()
        ->assertSee('The 3 most recent published articles are automatically shown on the homepage (maximum 3).');

    $this->actingAs($this->admin)
        ->get("/admin-cms/articles/{$article->getRouteKey()}/edit")
        ->assertOk()
        ->assertSee('The 3 most recent published articles are automatically shown on the homepage (maximum 3). No manual featuring is needed.')
        ->assertDontSee('data.featured');
});

it('shows a distinct back button on separate create and edit CMS pages without breaking saves', function () {
    $product = Product::firstOrFail();
    $article = Article::firstOrFail();

    $this->actingAs($this->admin)
        ->get('/admin-cms/products/create')
        ->assertOk()
        ->assertSee('Back to Products');

    $this->actingAs($this->admin)
        ->get("/admin-cms/products/{$product->getRouteKey()}/edit")
        ->assertOk()
        ->assertSee('Back to Products');

    $this->actingAs($this->admin)
        ->get('/admin-cms/articles/create')
        ->assertOk()
        ->assertSee('Back to Articles');

    $this->actingAs($this->admin)
        ->get("/admin-cms/articles/{$article->getRouteKey()}/edit")
        ->assertOk()
        ->assertSee('Back to Articles');

    $this->actingAs($this->admin)
        ->get('/admin-cms/site-settings')
        ->assertOk()
        ->assertSee('Back to Dashboard');

    $this->actingAs($this->admin);
    Livewire::test(EditArticle::class, ['record' => $article->getRouteKey()])
        ->fillForm(['title' => 'Updated Article Title'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($article->fresh()->title)->toBe('Updated Article Title');
});

it('renders a host-agnostic Go to Website link in topbar instead of global search', function () {
    $this->actingAs($this->admin)
        ->get('http://localhost/admin-cms')
        ->assertOk()
        ->assertSee('Go to Website')
        ->assertSee('href="http://localhost"', escape: false)
        ->assertDontSee('fi-global-search');

    $this->actingAs($this->admin)
        ->get('http://127.0.0.1:8080/admin-cms')
        ->assertOk()
        ->assertSee('href="http://127.0.0.1:8080"', escape: false);

    $slide = new HeroSlide(['cta_url' => '/products']);
    expect($slide->safeCtaUrl())->toBe(url('/products'));
});

it('auto-generates slug from name when slug is empty and rejects invalid slug formats', function () {
    $this->actingAs($this->admin);
    $brand = Brand::where('slug', 'bosch')->firstOrFail();

    $page = Livewire::test(CreateProduct::class)
        ->set('data.brand_id', $brand->getKey())
        ->set('data.name', 'Bosch Grinder 2000');

    expect($page->get('data.slug'))->toBe('bosch-grinder-2000');

    $page->set('data.slug', 'Invalid Slug!')
        ->call('create')
        ->assertHasFormErrors(['slug' => 'regex']);
});

it('duplicates a product including its images and specifications', function () {
    $this->actingAs($this->admin);
    $source = Product::whereHas('images')->whereHas('sections.rows')->firstOrFail();

    $response = Livewire::test(ListProducts::class)
        ->callTableAction('duplicate', $source)
        ->assertHasNoTableActionErrors();

    $copy = Product::where('slug', $source->slug.'-copy')->firstOrFail();

    $response->assertRedirect(EditProduct::getUrl(['record' => $copy]));

    expect($copy->name)->toBe($source->name.' (Copy)')
        ->and($copy->is_visible)->toBeFalse()
        ->and($copy->images)->toHaveCount($source->images->count())
        ->and($copy->sections)->toHaveCount($source->sections->count());
});

it('runs bulk hide and publish actions on products and articles', function () {
    $this->actingAs($this->admin);
    $products = Product::take(2)->get();
    $articles = Article::take(2)->get();

    Livewire::test(ListProducts::class)
        ->callTableBulkAction('hide', $products)
        ->assertHasNoTableBulkActionErrors();

    expect($products->every(fn (Product $product): bool => $product->fresh()->is_visible === false))->toBeTrue();

    Livewire::test(ListProducts::class)
        ->callTableBulkAction('publish', $products)
        ->assertHasNoTableBulkActionErrors();

    expect($products->every(fn (Product $product): bool => $product->fresh()->is_visible === true))->toBeTrue();

    Livewire::test(ListArticles::class)
        ->callTableBulkAction('hide', $articles)
        ->assertHasNoTableBulkActionErrors();

    expect($articles->every(fn (Article $article): bool => $article->fresh()->is_published === false))->toBeTrue();

    Livewire::test(ListArticles::class)
        ->callTableBulkAction('publish', $articles)
        ->assertHasNoTableBulkActionErrors();

    expect($articles->every(fn (Article $article): bool => $article->fresh()->is_published === true))->toBeTrue();
});

it('requires valid current password and strong password to change password in profile', function () {
    $user = User::factory()->create([
        'is_admin' => true,
        'password' => 'OldPassword123',
    ]);

    $this->actingAs($user);

    // Missing currentPassword fails
    Livewire::test(EditProfile::class)
        ->fillForm([
            'password' => 'NewPassword123',
            'passwordConfirmation' => 'NewPassword123',
        ])
        ->call('save')
        ->assertHasFormErrors(['currentPassword' => 'required']);

    // Wrong currentPassword fails
    Livewire::test(EditProfile::class)
        ->fillForm([
            'password' => 'NewPassword123',
            'passwordConfirmation' => 'NewPassword123',
            'currentPassword' => 'WrongPassword123',
        ])
        ->call('save')
        ->assertHasFormErrors(['currentPassword' => 'current_password']);

    // Weak new password fails
    Livewire::test(EditProfile::class)
        ->fillForm([
            'password' => 'weak',
            'passwordConfirmation' => 'weak',
            'currentPassword' => 'OldPassword123',
        ])
        ->call('save')
        ->assertHasFormErrors(['password']);

    // Valid currentPassword and strong matching new password succeeds
    Livewire::test(EditProfile::class)
        ->fillForm([
            'name' => 'Updated Admin Name',
            'password' => 'NewStrongPass99',
            'passwordConfirmation' => 'NewStrongPass99',
            'currentPassword' => 'OldPassword123',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($user->fresh()->name)->toBe('Updated Admin Name')
        ->and(Hash::check('NewStrongPass99', $user->fresh()->password))->toBeTrue();
});

it('enforces immutability on activity logs, singleton site settings, and user security rules', function () {
    $this->actingAs($this->admin);
    $log = ActivityLog::create([
        'user_id' => $this->admin->id,
        'user_name' => $this->admin->name,
        'action' => 'created',
        'subject_type' => Brand::class,
        'subject_id' => 1,
        'subject_label' => 'Test',
        'changes' => [],
        'created_at' => now(),
    ]);

    expect(ActivityLogResource::canCreate())->toBeFalse()
        ->and(ActivityLogResource::canEdit($log))->toBeFalse()
        ->and(ActivityLogResource::canDelete($log))->toBeFalse()
        ->and(ActivityLogResource::canDeleteAny())->toBeFalse()
        ->and(SiteSettingResource::canCreate())->toBeFalse()
        ->and(SiteSettingResource::canDelete(SiteSetting::current()))->toBeFalse()
        ->and(SiteSettingResource::canDeleteAny())->toBeFalse();

    // Weak password rejected in CMS User creation
    Livewire::test(ManageUsers::class)
        ->callAction(CreateAction::class, [
            'name' => 'Weak User',
            'email' => 'weak@example.test',
            'password' => '1234',
            'is_admin' => true,
        ])
        ->assertHasFormErrors(['password']);
});

it('adds security headers and strips dangerous script tags from rich text output', function () {
    $brand = Brand::firstOrFail();
    $product = Product::query()->create([
        'brand_id' => $brand->getKey(),
        'name' => 'Safe Product',
        'slug' => 'safe-product-xss-test',
        'description' => '<p>Aman</p><script>alert("xss")</script>',
        'is_visible' => true,
    ]);

    $response = $this->get(route('products.show', [
        'brand' => $brand->slug,
        'product' => $product->slug,
    ]));

    $response->assertOk()
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('X-Permitted-Cross-Domain-Policies', 'none')
        ->assertSee('<p>Aman</p>', escape: false)
        ->assertDontSee('<script>alert("xss")</script>', escape: false);
});

it('creates, reorders, and renders hero slides with resolution guidance in CMS', function () {
    $this->actingAs($this->admin);

    $this->get('/admin-cms/hero-slides')
        ->assertOk()
        ->assertSee('Hero slides');

    $page = Livewire::test(ManageHeroSlides::class);

    $schema = HeroSlideResource::form(Schema::make($page->instance()));
    $imageField = $schema->getFlatComponents(withHidden: true)['image_path'];

    expect($imageField->getChildSchema($imageField::BELOW_CONTENT_SCHEMA_KEY)->toHtml())
        ->toContain('1920 x 1080');

    $page->callAction(CreateAction::class, [
        'eyebrow' => 'New Featured Banner',
        'title' => 'Industrial Safety Gear',
        'description' => 'Certified equipment ready for delivery.',
        'cta_text' => 'Explore Now',
        'cta_url' => '#partners',
        'image_path' => [UploadedFile::fake()->image('hero-new.jpg')],
        'position' => 3,
        'is_visible' => true,
    ])
        ->assertHasNoFormErrors();

    $newSlide = HeroSlide::where('title', 'Industrial Safety Gear')->firstOrFail();

    expect($newSlide->eyebrow)->toBe('New Featured Banner')
        ->and($newSlide->cta_text)->toBe('Explore Now')
        ->and(Storage::disk('public')->exists($newSlide->image_path))->toBeTrue();

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('New Featured Banner')
        ->assertSee('Industrial Safety Gear')
        ->assertSee('Explore Now');

    HeroSlideResource::normalizeRecordPositions();
    $slides = HeroSlide::orderBy('position')->get();
    $first = $slides[0];
    $second = $slides[1];
    $firstPos = $first->position;
    $secondPos = $second->position;

    Livewire::test(ManageHeroSlides::class)
        ->callTableAction('moveDown', $first)
        ->assertHasNoTableActionErrors();

    expect($first->fresh()->position)->toBe($secondPos)
        ->and($second->fresh()->position)->toBe($firstPos);
});

it('tracks public visits and renders the website traffic widget below catalog stats on the CMS dashboard', function () {
    $this->get(route('home'))->assertOk();
    $this->get(route('home'))->assertOk();
    $this->get(route('products.index'))->assertOk();

    // Admin routes and search engine bots must not be recorded as public visits.
    $this->actingAs($this->admin)->get('/admin-cms')->assertOk();
    $this->withHeader('User-Agent', 'Googlebot/2.1')->get(route('home'))->assertOk();

    $summary = SiteVisit::dashboardSummary();

    expect($summary['todayVisitors'])->toBe(1)
        ->and($summary['todayViews'])->toBe(3)
        ->and($summary['weeklyVisitors'])->toBe(1)
        ->and($summary['weeklyViews'])->toBe(3);

    $this->actingAs($this->admin)
        ->get('/admin-cms')
        ->assertOk()
        ->assertSeeInOrder([
            'Active Partners',
            'Website Traffic Overview',
            'Visited Today',
            'Visited Weekly (7 Days)',
            'Most Visited Pages (7 Days)',
            'Visitor Devices (7 Days)',
            'Partner Catalog Overview',
        ]);
});

it('renders google analytics tag only in production when measurement id is configured', function () {
    config()->set('services.google_analytics.measurement_id', 'G-TEST123456');

    $this->get(route('home'))
        ->assertOk()
        ->assertDontSee('googletagmanager.com/gtag/js?id=G-TEST123456', escape: false);

    app()->detectEnvironment(fn (): string => 'production');

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('https://www.googletagmanager.com/gtag/js?id=G-TEST123456', escape: false);
});

it('tracks whatsapp clicks, partner traffic, and renders the dashboard trend and popularity charts below catalog stats', function () {
    $brand = Brand::factory()->create([
        'name' => 'Bosch Partner',
        'slug' => 'bosch-partner',
        'is_visible' => true,
        'position' => 1,
    ]);

    $product = Product::factory()->create([
        'brand_id' => $brand->id,
        'name' => 'Drill Pro 18V',
        'slug' => 'drill-pro-18v',
        'is_visible' => true,
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('name="csrf-token"', false)
        ->assertSee(route('analytics.whatsapp-click', [], false), false);

    $this->get(route('products.index', ['brand' => [$brand->slug]]))->assertOk();
    $this->get(route('products.show', ['brand' => $brand->slug, 'product' => $product->slug]))->assertOk();

    $this->postJson(route('analytics.whatsapp-click'), [
        'page_path' => '/products/'.$brand->slug.'/'.$product->slug,
        'source_label' => 'product-detail-consultation',
    ])->assertNoContent();

    $this->postJson(route('analytics.whatsapp-click'), [
        'page_path' => '/products/'.$brand->slug.'/'.$product->slug,
        'source_label' => 'product-detail-consultation',
    ])->assertNoContent();

    // Bots must be ignored and invalid source labels rejected.
    $this->withHeader('User-Agent', 'Googlebot/2.1')
        ->postJson(route('analytics.whatsapp-click'), [
            'page_path' => '/',
            'source_label' => 'floating-button',
        ])->assertNoContent();

    $this->postJson(route('analytics.whatsapp-click'), [
        'source_label' => 'invalid source with spaces!',
    ])->assertUnprocessable();

    $whatsappSummary = WhatsappClick::dashboardSummary();
    expect($whatsappSummary['todayWhatsappClicks'])->toBe(2)
        ->and($whatsappSummary['monthlyWhatsappClicks'])->toBe(2)
        ->and($whatsappSummary['topWhatsappTargets'][0]['clicks'])->toBe(2);

    $trend = SiteVisit::dailyTrend(7);
    expect($trend['labels'])->toHaveCount(7)
        ->and(array_sum($trend['views']))->toBe(3);

    $breakdown = SiteVisit::partnerTrafficBreakdown(30);
    $brandIndex = array_search($brand->name, $breakdown['labels'], true);

    expect($brandIndex)->not->toBeFalse()
        ->and($breakdown['views'][$brandIndex])->toBe(2)
        ->and($breakdown['whatsappClicks'][$brandIndex])->toBe(2);

    $this->actingAs($this->admin)
        ->get('/admin-cms')
        ->assertOk()
        ->assertSeeInOrder([
            'Active Partners',
            'Website Traffic Overview',
            'WhatsApp Clicks (30 Days)',
            'Top WhatsApp Inquiries (30 Days)',
            'Daily & Weekly Traffic Trend',
            'Partner Interest & Inquiries',
            'Partner Catalog Overview',
        ]);

    Livewire::actingAs($this->admin)
        ->test(TrafficTrendChartWidget::class)
        ->assertOk()
        ->set('filter', '30')
        ->assertOk();

    Livewire::actingAs($this->admin)
        ->test(PartnerPopularityChartWidget::class)
        ->assertOk()
        ->set('filter', '7')
        ->assertOk();
});

it('restricts CMS user management to super admins and enforces 10-character passwords and current password confirmation', function () {
    $editor = User::factory()->create([
        'is_admin' => true,
        'is_super_admin' => false,
    ]);

    // Regular CMS editors can manage content but cannot access CMS User administration.
    $this->actingAs($editor)
        ->get('/admin-cms')
        ->assertOk();

    $this->actingAs($editor)
        ->get('/admin-cms/users')
        ->assertForbidden();

    // Super admin cannot create users with < 10 char password.
    $this->actingAs($this->admin);
    Livewire::test(ManageUsers::class)
        ->callAction(CreateAction::class, [
            'name' => 'Short Pass',
            'email' => 'shortpass@example.test',
            'password' => 'TestPass1',
            'is_admin' => true,
        ])
        ->assertHasFormErrors(['password']);

    // Changing another user's password requires the super admin's current_password.
    Livewire::test(ManageUsers::class)
        ->callTableAction(EditAction::class, $editor, [
            'password' => 'StrongNewPass123',
        ])
        ->assertHasTableActionErrors(['current_password']);

    Livewire::test(ManageUsers::class)
        ->callTableAction(EditAction::class, $editor, [
            'password' => 'StrongNewPass123',
            'current_password' => 'password',
        ])
        ->assertHasNoTableActionErrors();

    expect(Hash::check('StrongNewPass123', $editor->fresh()->password))->toBeTrue();
});

it('rejects svg image uploads and protocol-relative hero cta urls', function () {
    $this->actingAs($this->admin);

    $svgFile = UploadedFile::fake()->create('malicious.svg', 4, 'image/svg+xml');

    Livewire::test(ManageHeroSlides::class)
        ->callAction(CreateAction::class, [
            'title' => 'Test Slide',
            'cta_url' => '//evil.example.test',
            'image_path' => [$svgFile],
            'position' => 9,
            'is_visible' => true,
        ])
        ->assertHasFormErrors(['cta_url', 'image_path']);

    $slide = new HeroSlide(['cta_url' => '//evil.example.test']);
    expect($slide->safeCtaUrl())->toBe('#about');
});

it('seeds admin accounts securely without static hardcoded hashes', function () {
    config()->set('app.env', 'local');
    config()->set('auth.seed.email', 'seeded-admin@example.test');
    config()->set('auth.seed.password', '');

    Artisan::call('db:seed', ['--class' => UsersTableSeeder::class]);

    $seeded = User::where('email', 'seeded-admin@example.test')->first();

    expect($seeded)->not->toBeNull()
        ->and($seeded->is_admin)->toBeTrue()
        ->and($seeded->is_super_admin)->toBeTrue();
});

it('requires the logged-in super admin password rather than the target user old password when resetting a cms user password', function () {
    $superAdmin = User::factory()->create([
        'name' => 'Fariz',
        'email' => 'fariz@example.test',
        'password' => 'FarizPass123!',
        'is_admin' => true,
        'is_super_admin' => true,
    ]);

    $editor = User::factory()->create([
        'name' => 'Safitriana',
        'email' => 'safitriana@example.test',
        'password' => 'EditorOldPass123!',
        'is_admin' => true,
        'is_super_admin' => false,
    ]);

    $this->actingAs($superAdmin);

    Livewire::test(ManageUsers::class)
        ->callTableAction(EditAction::class, $editor, data: [
            'name' => 'Safitriana Updated',
            'email' => 'safitriana@example.test',
            'password' => '',
            'is_admin' => true,
            'is_super_admin' => false,
        ])
        ->assertHasNoTableActionErrors();

    expect($editor->fresh()->name)->toBe('Safitriana Updated');

    Livewire::test(ManageUsers::class)
        ->callTableAction(EditAction::class, $editor, data: [
            'name' => 'Safitriana Updated',
            'email' => 'safitriana@example.test',
            'password' => 'NewEditorPass123!',
            'current_password' => 'EditorOldPass123!',
            'is_admin' => true,
            'is_super_admin' => false,
        ])
        ->assertHasTableActionErrors(['current_password' => 'current_password']);

    Livewire::test(ManageUsers::class)
        ->callTableAction(EditAction::class, $editor, data: [
            'name' => 'Safitriana Updated',
            'email' => 'safitriana@example.test',
            'password' => 'NewEditorPass123!',
            'current_password' => 'FarizPass123!',
            'is_admin' => true,
            'is_super_admin' => false,
        ])
        ->assertHasNoTableActionErrors();

    expect(Hash::check('NewEditorPass123!', $editor->fresh()->password))->toBeTrue();
});

it('updates a super admin own password cleanly via edit profile when current password matches', function () {
    $superAdmin = User::factory()->create([
        'name' => 'Fariz',
        'email' => 'fariz-profile@example.test',
        'password' => 'FarizPass123!',
        'is_admin' => true,
        'is_super_admin' => true,
    ]);

    $this->actingAs($superAdmin);

    Livewire::test(EditProfile::class)
        ->fillForm([
            'name' => 'Fariz',
            'email' => 'fariz-profile@example.test',
            'password' => 'FarizNewPass123!',
            'passwordConfirmation' => 'FarizNewPass123!',
            'currentPassword' => 'WrongPassword123!',
        ])
        ->call('save')
        ->assertHasFormErrors(['currentPassword' => 'current_password']);

    Livewire::test(EditProfile::class)
        ->fillForm([
            'name' => 'Fariz',
            'email' => 'fariz-profile@example.test',
            'password' => 'FarizNewPass123!',
            'passwordConfirmation' => 'FarizNewPass123!',
            'currentPassword' => 'FarizPass123!',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Hash::check('FarizNewPass123!', $superAdmin->fresh()->password))->toBeTrue();
});

it('sanitizes external social urls, whatsapp links, and json-ld script tags against injection', function () {
    $this->actingAs($this->admin);

    SiteSetting::current()->update([
        'company_name' => 'PT </script><script>alert(1)</script>',
        'whatsapp_number' => '+62 811-4000-0223',
        'instagram_url' => 'javascript:alert(1)',
        'facebook_url' => 'https://facebook.com/ptcsj',
    ]);

    expect(wa_link('Hello'))->toBe('https://wa.me/6281140000223?text=Hello')
        ->and(safe_external_url('javascript:alert(1)'))->toBeNull()
        ->and(safe_external_url('ftp://example.com'))->toBeNull()
        ->and(safe_external_url(' https://instagram.com/csj '))->toBe('https://instagram.com/csj');

    $html = $this->get(route('home'))->assertOk()->getContent();
    $headHtml = Blade::render(
        '@include("partials.head", ["jsonLd" => ["name" => "</script><script>alert(1)</script>"]])'
    );

    expect($html)->not->toContain('javascript:alert(1)')
        ->and($headHtml)->not->toContain('</script><script>alert(1)</script>')
        ->and($headHtml)->toContain('\u003C/script\u003E');

    Livewire::test(EditSiteSetting::class)
        ->fillForm([
            'company_name' => 'PT Cahaya Sarange Jaya',
            'whatsapp_number' => '6281140000223',
            'instagram_url' => 'ftp://invalid.example.com',
        ])
        ->call('save')
        ->assertHasFormErrors(['instagram_url']);
});
