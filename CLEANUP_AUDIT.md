# Forensic Code Audit & Production Readiness Report (`CLEANUP_AUDIT.md`)

**Proyek:** PT Cahaya Sarange Jaya (CSJ) — Company Profile, Product Catalog & Content Portal  
**Tanggal Audit:** 26 November 2026  
**Status Baseline Lokal (saat audit):**
- **Test Suite (Pest 5.3.7):** `79 passed` (`1267 assertions`, `94887 ms`)
- **Code Formatter (`vendor/bin/pint --test`):** `FAIL` pada 1 file (`database/seed-data/site-settings.php`)
- **Dependency Audit:** `composer audit` = `0 advisories` (`laravel/framework` `13.44.1`, `filament/filament` `5.12.0`, `livewire/livewire` `4.4.10`); `npm audit` = `0 vulnerabilities`. *(Catatan environment lokal: konfigurasi global Composer menyetel `[disable-tls] true`)*

---

## 1. Peta Arsitektur & Alur Data

### A. Tech Stack & Struktur Direktori Terdeteksi
- **Backend Framework:** Laravel `13.44.1` (PHP `^8.3`, struktur Laravel 11+ dengan `bootstrap/app.php` & `bootstrap/providers.php`).
- **Admin CMS:** Filament `5.12.0` + Livewire `4.4.10` pada path `/admin-cms` (`App\Providers\Filament\AdminPanelProvider`).
- **Frontend Publik:** Blade server-rendered (`resources/views/`) memakai **Bootstrap 5.3.0 & FontAwesome 6.4.0 via CDN**, **GSAP 3.12.5 + ScrollTrigger via CDN**, serta aset statis di `public/css/` (`style.css`, `responsive.css`, `product-detail.css`, `article.css`) dan `public/js/` (`script.js`, `product-gallery.js`) dengan cache-busting `filemtime()` via helper `style()`. Pipeline Vite/Tailwind (`resources/css/app.css`, `resources/js/app.js`, `vite.config.js`) terpasang namun tidak dimuat oleh template publik.
- **Database:** SQLite (default lokal di `.env`), mendukung MySQL/MariaDB/PostgreSQL (`config/database.php`). Data awal bersumber dari `database/seed-data/*.php` yang diimpor via Artisan command `app:import-catalog`.
- **Target Deployment:** Dual-target — Vercel serverless (`vercel.json`, `api/index.php`, `.vercelignore`) dan shared hosting/server tradisional (`public/index.php`, `public/.htaccess`).

### B. Entry Points & Alur Request
1. **HTTP Publik (`public/index.php` / `api/index.php` -> `bootstrap/app.php` -> `routes/web.php`):**
   - `GET /` -> `HomeController` (memuat `SiteSetting::current()`, `Brand`, `Client`, `ShowcaseProduct` atau fallback produk showcase, `GalleryImage`, dan 3 `Article` terbaru).
   - `GET /products` -> `ProductController@index` (filter `?brand[]=` dan pencarian client-side `?q=`).
   - `GET /products/{brand}` -> closure redirect ke `route('products.index', ['brand' => [$brand]])`.
   - `GET /products/{brand}/{product}` -> `ProductController@show` (detail produk, slider gambar, rich text deskripsi, bagian spesifikasi `ProductSection`/`ProductSectionRow`, serta tautan WhatsApp `wa.me/`).
   - `GET /articles` & `GET /articles/{article}` -> `ArticleController@index`, `ArticleController@show`.
   - `GET /{path}` (`where('path', '.*')`) -> `LegacyPageController` melakukan 301 redirect berdasarkan tabel `legacy_redirects`.
   - `GET /up` -> health check bawaan Laravel (`bootstrap/app.php:12`).
   - `GET /admin` -> redirect ke `/admin-cms` (`routes/web.php:17`).
2. **Alur Autentikasi & Admin CMS (`/admin-cms`):**
   - Panel Filament memakai guard session `web` (`config/auth.php`, `AdminPanelProvider::panel()`).
   - Middleware stack mencakup `EncryptCookies`, `AddQueuedCookiesToResponse`, `StartSession`, `AuthenticateSession`, `ShareErrorsFromSession`, `PreventRequestForgery`, `SubstituteBindings`, serta `authMiddleware([Authenticate::class])` (`app/Providers/Filament/AdminPanelProvider.php:556-569`).
   - Otorisasi panel dikontrol oleh `User::canAccessPanel(Panel $panel): bool` (`app/Models/User.php:26-29`) yang mensyaratkan `(bool) $this->is_admin === true`. Non-admin mendapat HTTP `403 Forbidden`; guest diarahkan ke `/admin-cms/login`.
   - Mutasi pada seluruh model CMS utama tercatat ke tabel `activity_logs` melalui trait `App\Models\Concerns\LogsActivity` bila ada `auth()->user()`.
3. **Koneksi Database & Eksternal:**
   - **Database:** Tabel `users`, `site_settings`, `brands`, `product_categories`, `products`, `product_images`, `product_sections`, `product_section_rows`, `showcase_products`, `clients`, `gallery_images`, `articles`, `legacy_redirects`, `activity_logs`, serta tabel sistem (`cache`, `jobs`, `sessions`).
   - **Layanan Eksternal (Browser / Client-side):**
     - CDN `cdn.jsdelivr.net` (Bootstrap 5.3.0 CSS/JS, GSAP 3.12.5) dan `cdnjs.cloudflare.com` (FontAwesome 6.4.0).
     - Google Maps `<iframe>` embed di `resources/views/home.blade.php:721-731,760-769`.
     - Link eksternal WhatsApp `https://wa.me/{number}` melalui `wa_link()`.
     - Tidak ada integrasi API eksternal server-to-server di backend (`config/services.php` hanya placeholder bawaan Laravel).

---

## 2. Klasifikasi Modul

### `KEEP` (Sudah Bersih dan Aman)
- `bootstrap/app.php` & `bootstrap/providers.php`
- `routes/web.php` (struktur rute bersih, parameter slug memakai constraint regex)
- `public/index.php`, `public/.htaccess`, `api/index.php`, `vercel.json`
- `app/Http/Controllers/ArticleController.php`
- `app/Http/Controllers/LegacyPageController.php`
- `app/Enums/ArticleCategory.php` & `app/Enums/ProductSectionType.php`
- `app/Models/Article.php`, `app/Models/Brand.php`, `app/Models/Client.php`, `app/Models/GalleryImage.php`, `app/Models/ProductCategory.php`, `app/Models/ProductImage.php`, `app/Models/ProductSection.php`, `app/Models/ProductSectionRow.php`, `app/Models/ShowcaseProduct.php`, `app/Models/User.php`, `app/Models/ActivityLog.php`
- `app/Filament/Pages/Dashboard.php`
- `app/Filament/Widgets/CatalogStatsWidget.php`, `PartnerCatalogWidget.php`, `PortalWelcomeWidget.php`, `SiteIdentityWidget.php`
- `app/Filament/Resources/*/Pages/*.php` (halaman Filament standar & ringkas)
- `public/js/product-gallery.js`
- `tests/Feature/CatalogPagesTest.php`, `tests/Feature/FilamentAdminTest.php`, `tests/Feature/CmsSeedIntegrityTest.php`, `tests/Feature/LegacyRedirectTest.php`

### `REFACTOR` (Berfungsi, tetapi Terlalu Gemuk, Duplikat, N+1, atau Melanggar Best Practice)
- `app/Providers/Filament/AdminPanelProvider.php` — 571 baris karena ~480 baris CSS kustom ditanam inline di `HEAD_END`.
- `resources/views/home.blade.php` — 855 baris; JSON-LD & alamat/peta kantor hardcoded alih-alih membaca `$siteSettings`; slug brand `['bosch', 'sata', 'sumato', 'buccheri']` hardcoded.
- `app/Models/SiteSetting.php` & `app/Support/helpers.php` — `SiteSetting::current()` tanpa memoization/cache menyebabkan puluhan query berulang per request via `wa_link()`.
- `resources/views/partials/footer.blade.php` — menjalankan query Eloquent langsung di view partial (`Brand::query()->visible()->ordered()->get()`).
- `app/Http/Controllers/ProductController.php` & `app/Models/Product.php` — 2 query terpisah di `index()`, tidak ada eager loading `images`/`sections.rows`/`brand` di `show()`, `$product->url` rentan null/lazy load.
- `app/Http/Controllers/HomeController.php` — berisi fallback logic showcase interleaving yang cukup panjang (sebaiknya diekstrak ke query/service method).
- `app/Filament/Concerns/HasOrderActions.php` & `resources/views/filament/tables/columns/order-arrows-column.blade.php` — memicu 4 query `EXISTS` per baris tabel + reorder tanpa `lockForUpdate()`.
- `app/Filament/Resources/Products/ProductResource.php` — tidak menyediakan field `product_category_id` padahal produk mendukung kategori; menduplikasi opsi `ProductSectionType`.
- `app/Filament/Resources/Articles/ArticleResource.php` — menduplikasi opsi `ArticleCategory::options()`.
- `app/Filament/Resources/Clients/ClientResource.php` & `GalleryImageResource.php` — komponen `FileUpload` tanpa `->maxSize(...)`.
- `app/Filament/Resources/ProductCategories/ProductCategoryResource.php` — tersembunyi dari navigasi (`shouldRegisterNavigation() => false`) meski tidak ada relasi manager di `BrandResource` maupun selector di `ProductResource`.
- `app/Console/Commands/ImportCatalogCommand.php` — duplikasi logika showcase & site settings; `truncateContent()` berada di luar transaksi; memakai `exit()` alih-alih return error code.
- `app/Console/Commands/ExportSiteSettingsCommand.php` — dead branch `if (! $settings)`, tanpa pengecekan gagal tulis file, output `var_export()` tidak sesuai standar Pint.
- `database/migrations/2026_11_24_045528_create_showcase_products_table.php` — data migration memanggil model `Brand` langsung & menduplikasi logika showcase dari `ImportCatalogCommand`.
- `database/seeders/SiteSettingSeeder.php` — seeder terpisah yang tidak dipanggil `DatabaseSeeder`.
- `public/js/script.js`, `public/css/style.css`, `public/css/responsive.css` — mengandung dead code untuk `.about-tab`, `#contact-form`, dan path aset legacy `assets/images/product_partner/...`.
- `resources/views/products/show.blade.php` & `resources/views/articles/show.blade.php` — render rich text `{!! ... !!}` tanpa sanitasi defense-in-depth; beberapa view (`partials/head.blade.php`, `layouts/app.blade.php`, `home.blade.php`) memuat CDN eksternal tanpa SRI `integrity`.

### `REBUILD` (Berisiko Tinggi, Rusak Secara Logika, Celah Keamanan, atau Sampah Codebase)
- `database/seeders/UsersTableSeeder.php` — menghapus seluruh isi tabel `users` (`\DB::table('users')->delete()`) lalu menyisipkan credential & `remember_token` statis yang tertulis di repositori.
- `app/Filament/Resources/LegacyRedirects/LegacyRedirectResource.php` & `app/Models/LegacyRedirect.php` — `Select` `route_name` mengizinkan rute internal/berparameter dan `$record->destinationUrl()` bisa melempar `UrlGenerationException` (HTTP 500) jika parameter route tidak lengkap.
- `app/Filament/Resources/Brands/BrandResource.php` (validasi `slug`), `ProductResource.php` (validasi `slug`), `ArticleResource.php` (validasi `slug`) — tidak memvalidasi regex slug terhadap aturan ketat `routes/web.php`, berpotensi memicu HTTP 500 di `/` dan `/products`.
- `app/Filament/Resources/ActivityLogs/ActivityLogResource.php` & `SiteSettingResource.php` & `UserResource.php` — celah otorisasi/kebijakan eksplisit (`canEdit`/`canDelete`/`canDeleteAny` pada log & site settings, serta kebijakan password & proteksi self-demotion di `UserResource`).
- File/simbol mati & debris: `app/ArticleCategory.php` (enum kosong bertabrakan nama), file root `all())` & `getColors())` (output error Tinker), serta `public/hot` (file dev server Vite tertinggal).

---

## 3. Daftar Temuan Kritis (Diurutkan Berdasarkan Tingkat Keparahan)

### Critical

1. **Seeder User Menghapus Seluruh Akun & Menyimpan Kredensial Statis di Git**
   - **Lokasi:** `database/seeders/UsersTableSeeder.php:17-31`
   - **Detail:** `UsersTableSeeder::run()` menjalankan `\DB::table('users')->delete()` sebelum memasukkan satu akun admin statis (`admin@csj.com`), hash bcrypt tetap, serta string `remember_token` hardcoded. Jika seeder dijalankan pada environment aktif/staging/produksi dengan `db:seed`, seluruh akun admin tambahan akan terhapus dan akun default dengan kredensial/remember token yang terekspos di repositori langsung dibuat ulang.
   - **Rekomendasi Tahap 2:** Ganti `delete()` dengan `firstOrCreate`/`updateOrCreate` berdasarkan email dari `.env` (`ADMIN_SEED_EMAIL`, `ADMIN_SEED_PASSWORD`), hapus `remember_token` statis, dan tolak password seed default di environment `production`.

### High

2. **Output Raw HTML `{!! ... !!}` Tanpa Sanitasi & Tanpa HTTP Security Headers**
   - **Lokasi:** `resources/views/products/show.blade.php:138`, `resources/views/articles/show.blade.php:42`, `resources/views/partials/head.blade.php:35,37`, `resources/views/layouts/app.blade.php:14`, `resources/views/home.blade.php:852-853`, `public/.htaccess:1-25`
   - **Detail:** `$productModel->description` dan `$articleModel->body` dirender dengan `{!! ... !!}` tanpa HTML sanitizer saat render (`Str::sanitizeHtml()`). Meskipun saat ini hanya admin terautentikasi yang dapat mengisi via Filament `RichEditor`, kompromi satu akun editor atau paste konten eksternal berbahaya dapat memicu Stored XSS ke pengunjung publik. Aplikasi juga belum mengirim header `Content-Security-Policy`, `X-Frame-Options`, `X-Content-Type-Options`, atau `Referrer-Policy`, serta CDN pihak ketiga belum memakai atribut SRI `integrity`.
   - **Rekomendasi Tahap 2:** Terapkan sanitasi HTML aman saat menyimpan/merender rich text, tambahkan middleware security headers untuk respon web, dan lengkapi SRI/self-host aset kritis.

3. **Input CMS Tidak Tervalidasi Mengakibatkan Crash HTTP 500 (`UrlGenerationException`)**
   - **Lokasi:** `app/Filament/Resources/Brands/BrandResource.php:54-58`, `app/Filament/Resources/Products/ProductResource.php:54-58`, `app/Filament/Resources/Articles/ArticleResource.php:57-61`, `app/Filament/Resources/LegacyRedirects/LegacyRedirectResource.php:53-68,85-90`, `app/Models/Product.php:98-104`, `app/Models/LegacyRedirect.php:35-38`, `routes/web.php:15,32-40`
   - **Detail:** Rute publik di `routes/web.php:15` hanya menerima slug `[a-z0-9]+(?:-[a-z0-9]+)*`. Form CMS untuk `Brand`, `Product`, dan `Article` tidak menerapkan aturan validasi regex tersebut. Jika satu produk atau partner disimpan dengan huruf kapital, spasi, atau simbol di `slug`, pemanggilan `route('products.show', ...)` di `$product->url` akan melempar `UrlGenerationException` dan menjatuhkan halaman `/` dan `/products` (500 error). Begitu juga pada `LegacyRedirectResource`: opsi `route_name` mengikutsertakan seluruh rute internal (termasuk route berparameter/Filament) tanpa validasi parameter, sehingga tabel `/admin-cms/legacy-redirects` (`line 87`) langsung error 500 jika ada route yang parameternya kurang.
   - **Rekomendasi Tahap 2 & 4:** Tambahkan validasi regex slug ketat (plus auto-slugify/normalization) di form CMS & model, batasi `LegacyRedirectResource` hanya pada public route yang valid, dan tangani kegagalan resolusi URL secara aman.

4. **Celah Otorisasi Eksplisit & Pengaturan Akun di CMS (`ActivityLog`, `SiteSetting`, `User`)**
   - **Lokasi:** `app/Filament/Resources/ActivityLogs/ActivityLogResource.php:33-36`, `app/Filament/Resources/SiteSettings/SiteSettingResource.php:22-174`, `app/Filament/Resources/Users/UserResource.php:54-64,91-95`
   - **Detail:**
     - `ActivityLogResource` hanya meng-override `canCreate(): false` dan belum meng-override `canEdit(): false`, `canDelete(): false`, `canDeleteAny(): false` (serta tidak ada `ActivityLogPolicy`), sehingga proteksi immutability log di sisi server belum lengkap.
     - `SiteSettingResource` tidak meng-override `canCreate(): false`, `canDelete(): false`, `canDeleteAny(): false`.
     - `UserResource` tidak memaksa panjang/kompleksitas minimal password (`Password::defaults()` / `minLength(8)`) dan belum mencegah admin mencabut akses `is_admin` akunnya sendiri lewat `EditAction` (berpotensi membuat sistem tanpa satu pun admin).
   - **Rekomendasi Tahap 2:** Tambahkan Laravel Policy dan/atau method otorisasi resource eksplisit (`canCreate`/`canEdit`/`canDelete`), wajibkan `Password::defaults()` pada `UserResource`, serta proteksi admin terakhir.

5. **Upload Gambar CMS Tanpa Batas Ukuran File (`maxSize`)**
   - **Lokasi:** `ArticleResource.php:78,88`, `BrandResource.php:67`, `ClientResource.php:63,79`, `GalleryImageResource.php:52,61`, `ProductResource.php:70,88`, `SiteSettingResource.php:122,128,134`
   - **Detail:** Seluruh 12 `FileUpload` memakai `->image()`, tetapi tidak satu pun mengatur batas ukuran file (`->maxSize(...)`). Unggahan file sangat besar hanya dibatasi oleh `php.ini` / Livewire default, membuka risiko kelelahan memori/penyimpanan dan kegagalan tidak konsisten di server produksi.
   - **Rekomendasi Tahap 2 & 4:** Tetapkan batas `->maxSize(...)` yang terukur pada setiap field upload (dan opsi pembersihan file yatim jika diperlukan).

### Medium

6. **Query Berulang & N+1 Query pada Halaman Publik dan Admin CMS**
   - **Lokasi:** `app/Models/SiteSetting.php:45-50`, `app/Support/helpers.php:36-47`, `resources/views/partials/footer.blade.php:40`, `app/Http/Controllers/ProductController.php:37-60,70-87`, `resources/views/products/partials/section-content.blade.php:3,12,18`, `resources/views/filament/tables/columns/order-arrows-column.blade.php:5-6`, `app/Filament/Concerns/HasOrderActions.php:41,49`
   - **Detail:**
     - `SiteSetting::current()` mengeksekusi query database setiap kali dipanggil tanpa cache/memoization; `wa_link()` memanggilnya di setiap kartu produk pada `/products`.
     - `footer.blade.php:40` menjalankan query `Brand` langsung di Blade pada setiap page load.
     - `ProductController::index()` melakukan query `Brand` dua kali; `ProductController::show()` tidak melakukan `load(['images', 'sections.rows', 'brand'])`, memicu N+1 query per section pada halaman detail produk.
     - `order-arrows-column.blade.php` + `HasOrderActions` menjalankan 4 query `EXISTS` per baris di tabel CMS (`Brand`, `Client`, `GalleryImage`, `ShowcaseProduct`).
   - **Rekomendasi Tahap 3 & 4:** Memoize/cache `SiteSetting::current()` (dan invalidate saat `saved`/`deleted`), oper data footer melalui view composer/cache, tambah eager loading di `ProductController@show`, dan hitung min/max `position` sekali di awal alih-alih query per baris.

7. **Race Condition Saat Mengubah Urutan Record (`HasOrderActions`)**
   - **Lokasi:** `app/Filament/Concerns/HasOrderActions.php:55-116`
   - **Detail:** `normalizeRecordPositions()` dijalankan di luar transaksi dan tanpa `lockForUpdate()`, sehingga aksi reorder bersamaan oleh dua admin dapat menimpa nilai `position`.
   - **Rekomendasi Tahap 4:** Bungkus proses normalisasi dan swap posisi dalam satu `DB::transaction` dengan locking (`lockForUpdate()`).

8. **Command Import & Export Kurang Aman Terhadap Kegagalan (`--fresh`, `exit()`, Silent Write)**
   - **Lokasi:** `app/Console/Commands/ImportCatalogCommand.php:30-43,72-76`, `app/Console/Commands/ExportSiteSettingsCommand.php:18-22,45`
   - **Detail:** `app:import-catalog --fresh` menghapus seluruh tabel konten di luar transaksi sebelum import dimulai; `seedData()` memakai `exit(self::FAILURE)` yang mematikan seluruh proses Artisan. Sementara `app:export-site-settings` punya dead condition `if (! $settings)`, tidak memvalidasi hasil `file_put_contents()`, dan output `var_export()` melanggar format Laravel Pint (`database/seed-data/site-settings.php`).
   - **Rekomendasi Tahap 3 & 4:** Pindahkan `truncateContent()` ke dalam `DB::transaction`, ganti `exit()` dengan exception/return failure yang aman, hapus dead branch di `ExportSiteSettingsCommand`, validasi hasil write file, dan format hasil export sesuai Pint.

9. **God Files (`AdminPanelProvider.php`, `home.blade.php`) & Duplikasi Logika Showcase/Seeder**
   - **Lokasi:** `app/Providers/Filament/AdminPanelProvider.php:63-542`, `resources/views/home.blade.php:12-43,360,415,715-782`, `app/Http/Controllers/HomeController.php:30-92`, `database/migrations/2026_11_24_045528_create_showcase_products_table.php:24-58`, `app/Console/Commands/ImportCatalogCommand.php:102-124,344-381`, `database/seeders/SiteSettingSeeder.php`
   - **Detail:**
     - `AdminPanelProvider.php` menyematkan ~480 baris `<style>` CSS langsung di `HEAD_END`.
     - `home.blade.php` mencampur JSON-LD hardcoded (alamat di JSON-LD baris 28-40 berbeda dengan `site-settings.php` baris 12-13), alamat kantor di bagian Contact hardcoded tidak membaca `$siteSettings->address_primary`/`address_secondary`, dan slug brand `['bosch', 'sata', 'sumato', 'buccheri']` tertulis statis di Blade.
     - Logika pemilihan 8 produk showcase disalin identik antara migrasi `2026_11_24_045528` (yang juga memanggil model Eloquent `Brand`) dan `ImportCatalogCommand`.
   - **Rekomendasi Tahap 3:** Pindahkan CSS Filament ke stylesheet terpisah, hubungkan JSON-LD & bagian Contact `home.blade.php` dengan `$siteSettings`, ekstrak showcase builder & interleaving logic ke service/action khusus.

10. **Pengelolaan Kategori Produk di CMS Terputus**
    - **Lokasi:** `app/Filament/Resources/ProductCategories/ProductCategoryResource.php:41-44`, `app/Filament/Resources/Products/ProductResource.php:153-169,199`
    - **Detail:** `ProductCategoryResource` disembunyikan dari sidebar navigasi, sedangkan `ProductResource::form()` tidak menyediakan field `Select::make('product_category_id')` meskipun tabel produk menampilkannya dan relasi ada di DB.
    - **Rekomendasi Tahap 3:** Evaluasi dengan preservasi fitur: tambahkan selector `product_category_id` (opsional, terfilter per `brand_id`) pada `ProductResource` atau sediakan akses pengelolaan kategori yang jelas.

11. **Drift Konfigurasi Environment & Artefak Dev Server (`public/hot`, `.env.example`, `vercel.json`)**
    - **Lokasi:** `public/hot`, `.env.example:30,40`, `.env:30,40`, `vercel.json:50-56`, `vite.config.js`, `resources/views/layouts/app.blade.php`
    - **Detail:** File `public/hot` (`http://0.0.0.0:5173`) tertinggal di repo/public padahal layout web publik tidak memakai `@vite` (dan `resources/js/app.js` kosong). Konfigurasi default `.env.example` vs `.env` vs `vercel.json` berbeda pada `SESSION_DRIVER` dan `CACHE_STORE`. Selain itu `SiteSettingResource.php:55-58` belum memvalidasi format digit nomor WhatsApp.
    - **Rekomendasi Tahap 2, 3, & 5:** Hapus `public/hot` dan pastikan `.env.example`, dokumentasi deployment, dan template environment `staging`/`production` konsisten; tambahkan validasi nomor WhatsApp.

12. **Dead Code & File Sampah Codebase**
    - **Lokasi:** `all())`, `getColors())`, `app/ArticleCategory.php:1-8`, `public/js/script.js:144-249,354-400,417-446`, `public/css/style.css:449,715-850,3516`, `public/css/responsive.css:224-239,292`, `app/Filament/Resources/Products/ProductResource.php:120-127`, `app/Filament/Resources/Articles/ArticleResource.php:103-108,158-161`
    - **Detail:**
      - Terdapat 2 file sampah di root repo (`all())` dan `getColors())`) berisi output parse error Tinker.
      - Terdapat file enum kosong duplikat `app/ArticleCategory.php` selain `app/Enums/ArticleCategory.php`.
      - `public/js/script.js` mengeksekusi fungsi untuk `.about-tab`, `.about-tab-panel`, `#contact-form`, dan fallback gambar `assets/images/product_partner/...` yang sudah tidak ada di DOM (`public/css/style.css` dan `responsive.css` juga menyimpan rule mati terkait).
      - `ProductResource` & `ArticleResource` menduplikasi opsi enum daripada memanggil `::options()`.
    - **Rekomendasi Tahap 3:** Hapus file sampah root & `app/ArticleCategory.php`, bersihkan dead JS/CSS yang diverifikasi tidak dipakai, dan gunakan `::options()` dari enum.

### Low

13. **Celah Minor Infrastruktur, Index Schema, Boilerplate, dan Environment Lokal**
    - **Lokasi:** `database/migrations/2026_11_25_084252_create_activity_logs_table.php`, `database/migrations/2026_11_24_045528_create_showcase_products_table.php`, `database/factories/*Factory.php`, `tests/Feature/ExampleTest.php`, `tests/Unit/ExampleTest.php`, `app/Providers/AppServiceProvider.php`, `database/seed-data/site-settings.php`, `package.json`, konfigurasi global Composer lokal
    - **Detail:**
      - Index query belum lengkap pada `activity_logs` (`['subject_type', 'subject_id']`, `action`) dan `showcase_products` (`position`).
      - 11 factory model masih stub kosong; `ExampleTest` masih boilerplate bawaan Laravel; `tests/Feature/FilamentAdminTest.php` menulis file upload dummy test langsung ke disk `public` (`storage/app/public/images/`) tanpa `Storage::fake()` atau cleanup.
      - `AppServiceProvider` belum mengaktifkan `Model::preventLazyLoading(! app()->isProduction())` untuk mendeteksi N+1 saat pengembangan/test.
      - `vendor/bin/pint --test` gagal pada `database/seed-data/site-settings.php`.
      - Paket frontend Tailwind/Vite di `package.json` tidak dikonsumsi template publik saat runtime (hanya tooling dev/build boilerplate).
      - Konfigurasi Composer lokal di mesin developer memiliki `[disable-tls] true`.
    - **Rekomendasi Tahap 3, 4, & 5:** Lengkapi index, aktifkan `preventLazyLoading` non-produksi, perbaiki Pint pada `site-settings.php`, rapikan factory/test, siapkan structured error logging & deployment readiness check, serta sarankan mengaktifkan kembali verifikasi TLS di Composer global lokal.

---

## Ringkasan Rencana Eksekusi Lanjutan (Menunggu Persetujuan)

- **Tahap 2 (Security Hardening):** Perbaikan `UsersTableSeeder`, sanitasi rich HTML `{!! ... !!}`, security headers middleware, validasi slug/route/WhatsApp/password/FileUpload `maxSize`, serta penguncian otorisasi `ActivityLogResource`, `SiteSettingResource`, dan `UserResource`.
- **Tahap 3 (Refactoring & Pembersihan):** Pembersihan file sampah (`all())`, `getColors())`, `app/ArticleCategory.php`, `public/hot`), dead JS/CSS, ekstraksi CSS `AdminPanelProvider`, sinkronisasi `home.blade.php` dengan `SiteSetting`, penghapusan duplikasi showcase/seeder, dan Pint cleanup.
- **Tahap 4 (Performa & Edge Case):** Caching/memoization `SiteSetting::current()` & data footer, eager loading `ProductController@show`, penghilangan N+1 di `HasOrderActions`/`order-arrows-column`, row locking reorder, perbaikan transaksi `--fresh` & `ExportSiteSettingsCommand`, serta penambahan index DB.
- **Tahap 5 (Infrastruktur & Testing):** Pemisahan config environment/kesiapan deployment, penambahan regression & security tests di Pest, `Model::preventLazyLoading()` non-produksi, dan structured logging untuk error kritis.
