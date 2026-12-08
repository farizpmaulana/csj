# Mobile UI/UX Audit Report (`375×812` & `360×800`)

**Target:** `http://localhost/csj` (5 Rute Publik)
**Viewport Uji:** `375×812` (iPhone) dan `360×800` (Android kecil)
**Framework:** `antislop-layoutmobile` + 5 Kriteria Estetika & Proporsi Mobile (Above the Fold, Vertical Pacing, Card Density & Media Ratio, Typography Hierarchy & Wrapping, Visual Clutter & Baseline)

---

## Ringkasan Baseline Mobile

| Rute | File Utama | Tinggi (`375px`) | Horizontal Overflow | Input `< 16px` | Floating WA Clearance |
|---|---|---|---|---|---|
| `GET /` (Home) | [home.blade.php](resources/views/home.blade.php) | `9.770 px` | `0 px` (`overflow-x: clip`) | Tidak ada | Aman (`padding-bottom: 80px` di footer) |
| `GET /products` (Products Index) | [products/index.blade.php](resources/views/products/index.blade.php) | `6.499 px` | `0 px` | Search `16px` | Aman |
| `GET /products/{brand}/{product}` (Product Detail) | [products/show.blade.php](resources/views/products/show.blade.php) | `3.105 px` | `0 px` | Tidak ada | Aman |
| `GET /articles` (Articles Index) | [articles/index.blade.php](resources/views/articles/index.blade.php) | `3.640 px` | `0 px` | Tidak ada | Aman |
| `GET /articles/{article}` (Article Detail) | [articles/show.blade.php](resources/views/articles/show.blade.php) | `2.841 px` | `0 px` | Tidak ada | Aman |

---

## 1. Home (`GET /`)

### H-01: Tombol Prev/Next Hero Menabrak Judul Utama (`<h1>`)
- **Lokasi:** Home / Hero `#home`, `resources/views/home.blade.php` (baris 97–106), `public/css/style.css` (baris 503–535), `public/css/responsive.css` (baris 1014–1028).
- **Diagnosis Visual:** Pada `375×812`, tombol lingkaran `<-` dan `->` berada di tengah vertikal layar (`top: 50%`) sehingga menimpa kata `"PT."` dan ujung kanan `"Jaya"` pada `<h1>`. Penyebabnya: `.banner-nav` tetap memiliki `top: 50%; transform: translateY(-50%);` (`style.css:505-506`) dan `.banner-nav-btn` masih mewarisi `top: 50%`, sehingga `bottom: 16px !important;` pada `responsive.css:1019` tidak memindahkan tombol ke bawah.
- **Solusi Desain Konkret:** Di `responsive.css` (`@media (max-width: 767.98px)`), pindahkan `.banner-nav` dan `.banner-nav-btn` ke bawah hero sejajar progress bar:
  ```css
  .hero-section .banner-nav {
      top: auto !important;
      bottom: 16px !important;
      transform: none !important;
  }
  .hero-section .banner-nav-btn {
      top: auto !important;
      bottom: 0 !important;
      transform: none !important;
  }
  ```
- **Dampak Visual:** **High Visual Impact**

### H-02: Animasi Masuk Hero Terlalu Lambat & Ruang Putih Kosong di Bawah Fold `812px`
- **Lokasi:** Home / Hero `#home` & `#about`, `public/css/style.css` (baris 1982–2036), `public/css/responsive.css` (baris 971–974).
- **Diagnosis Visual:** Pada render awal `360×800` dan `375×812`, subjudul `<p>` tampak redup/gelap dan `<h1>` di `360×800` belum muncul pada frame awal karena `.hero-copy` memakai staggered `animation-delay` hingga `880ms` (`1.2s` untuk CTA) dari `opacity: 0`. Di samping itu, `.banner-slider` berhenti di `580px`, menyisakan ruang putih kosong `~230px` di layar pertama `812px` karena `#about` masih `opacity: 0` sebelum di-scroll.
- **Solusi Desain Konkret:** Nonaktifkan animasi masuk yang menunda visibilitas teks hero pada mobile (`<= 767.98px`) dan sesuaikan tinggi hero menjadi `clamp(480px, calc(100svh - 68px), 680px)` agar layar pertama terisi penuh proporsional.
- **Dampak Visual:** **High Visual Impact**

### H-03: Wall of Cards di `#why-us` (4 Kartu Penuh 1 Kolom)
- **Lokasi:** Home / Why Choose Us `#why-us`, `resources/views/home.blade.php` (baris 448–481), `public/css/responsive.css` (baris 1164–1180).
- **Diagnosis Visual:** Keempat `.value-card` ditumpuk 1 kolom penuh dengan padding besar, memakan lebih dari `1.100px` tinggi vertikal.
- **Solusi Desain Konkret:** Gunakan grid 2 kolom kompak (`grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px;`) dengan padding internal ringkas (`16px 14px`) pada layar `420px–767px`, atau horizontal snap-scroll `82%` lebar kartu di `< 420px`.
- **Dampak Visual:** **High Visual Impact**

### H-04: Section `#recent-articles` Menumpuk 3 Kartu Artikel Penuh (~1.550px)
- **Lokasi:** Home / Recent Articles `#recent-articles`, `resources/views/home.blade.php` (baris 600–630), `public/css/style.css` (baris 3900–3904).
- **Diagnosis Visual:** Tiga kartu artikel penuh ditumpuk vertikal 1 kolom, menciptakan *scroll fatigue* di akhir halaman.
- **Solusi Desain Konkret:** Ubah `.recent-articles-grid` pada `<= 767.98px` menjadi horizontal snap-scroll (`grid-auto-flow: column; grid-auto-columns: 82%; overflow-x: auto; scroll-snap-type: x mandatory;`).
- **Dampak Visual:** **Medium Polish**

### H-05: Teks Overlay `#gallery` Terpotong & Mepet ke Tombol Zoom
- **Lokasi:** Home / Gallery `#gallery`, `resources/views/home.blade.php` (baris 528–542), `public/css/responsive.css` (baris 1215–1229).
- **Diagnosis Visual:** Pada grid 2 kolom (`~165px` per foto), caption 2 baris terpotong ellipsis dan jaraknya terlalu rapat dengan tombol zoom `44×44px`.
- **Solusi Desain Konkret:** Tampilkan hanya tombol zoom `44×44px` di pojok gambar saat mobile, dan tampilkan caption lengkap di dalam `#galleryModal`.
- **Dampak Visual:** **Medium Polish**

### H-06: Dua Peta Google Maps Bertumpuk di `#contact` (`~1.150px`)
- **Lokasi:** Home / Contact `#contact`, `resources/views/home.blade.php` (baris 645–723), `public/css/responsive.css` (baris 1238–1242).
- **Diagnosis Visual:** Dua blok kantor (`Balikpapan` + `Jakarta`) dengan masing-masing iframe `200px` memanjang sebelum tombol kontak WhatsApp/Email terlihat.
- **Solusi Desain Konkret:** Turunkan tinggi `.map-container` di mobile menjadi `150px` atau gunakan tab switcher (`Balikpapan | Jakarta`).
- **Dampak Visual:** **Medium Polish**

---

## 2. Products Index (`GET /products`)

### P-01: Pill Filter Terpotong Canggung di Tepi Kanan Tanpa Petunjuk Scroll
- **Lokasi:** Products Index / Filter Sidebar, `resources/views/products/index.blade.php` (baris 38–62), `public/css/product-detail.css` (baris 1647–1668).
- **Diagnosis Visual:** Pada `375×812`, pill `"Buccheri Safety Shoes"` terpotong menjadi `"Bucc"` di tepi kanan kontainer tanpa petunjuk gradien pudar.
- **Solusi Desain Konkret:** Tambahkan `-webkit-mask-image: linear-gradient(to right, #000 88%, transparent 100%); mask-image: linear-gradient(to right, #000 88%, transparent 100%); padding-right: 20px;` pada `.products-filter-options`.
- **Dampak Visual:** **High Visual Impact**

### P-02: Placeholder Search Input Terpotong & Header Brand Terlalu Sempit
- **Lokasi:** Products Index / Search & Brand Heading, `resources/views/products/index.blade.php` (baris 76–126), `public/css/product-detail.css` (baris 1681–1707).
- **Diagnosis Visual:** Placeholder `"Search products, models, or specifications"` terpotong di sebelah tombol `Search`, dan logo brand `64×44px` menyisakan ruang kosong di bawahnya karena teks di kanan turun menjadi 4 baris sempit.
- **Solusi Desain Konkret:** Persingkat placeholder menjadi `"Search products or models..."` dan atur `.products-brand-heading` di `<= 575.98px` agar logo + judul brand tampil satu baris di atas deskripsi 100% lebar.
- **Dampak Visual:** **Medium Polish**

### P-03: Scroll Fatigue Panjang (`6.499px`) pada Daftar Semua Produk
- **Lokasi:** Products Index / `.catalog-grid` & `.catalog-card`, `resources/views/products/partials/card.blade.php`, `public/css/product-detail.css` (baris 1734–1799).
- **Diagnosis Visual:** Kartu 2 kolom memuat gambar `1:1` + judul 2 baris + excerpt 2 baris + tombol penuh `Request Price`, membuat tinggi halaman sangat panjang (`6.499px`).
- **Solusi Desain Konkret:** Sembunyikan `.catalog-card-excerpt` di `<= 575.98px` agar kartu lebih padat dan fokus pada foto + judul + tombol aksi.
- **Dampak Visual:** **Medium Polish**

---

## 3. Product Detail (`GET /products/{brand}/{product}`)

### PD-01: CTA Utama (`WhatsApp Consultation` & `Request Price`) Terlempar ke Bawah Fold `812px`
- **Lokasi:** Product Detail / `.product-overview`, `resources/views/products/show.blade.php` (baris 22–96), `public/css/product-detail.css` (baris 1522–1534).
- **Diagnosis Visual:** Pada `375×812`, kedua tombol CTA utama tidak terlihat di layar pertama karena tergeser oleh padding kartu `.product-overview` (`18px`), tinggi galeri + thumbnail, eyebrow, H1, subtitle, dan trust bullets. Juga terdapat 3 lapis border bersarang (`.product-overview` -> `.product-gallery-stage` -> thumbnail).
- **Solusi Desain Konkret:** Di `<= 767.98px`, hilangkan border/padding luar `.product-overview` (`padding: 0; border: 0; background: transparent; box-shadow: none; gap: 14px;`), dan batasi `.product-gallery-stage` menjadi `aspect-ratio: 4 / 3; max-height: 250px;` agar CTA utama terlihat di layar pertama.
- **Dampak Visual:** **High Visual Impact**

### PD-02: Tombol Panah Galeri Menutupi Foto & Tabel Spesifikasi Membungkus Label 3 Baris
- **Lokasi:** Product Detail / Gallery & Spec Table, `resources/views/products/show.blade.php` (baris 42–54), `public/css/product-detail.css` (baris 1584–1594).
- **Diagnosis Visual:** Tombol `<` dan `>` (`44px`) menutupi sisi kiri-kanan foto pada stage sempit, dan label tabel seperti `"Dimensions (L × W × H)"` terpecah 3 baris.
- **Solusi Desain Konkret:** Geser `.product-gallery-control` lebih dekat ke tepi (`left/right: 6px`), dan atur padding tabel spesifikasi mobile ke `10px 12px` (`font-size: 0.875rem`) dengan lebar kolom `42% / 58%`.
- **Dampak Visual:** **Medium Polish**

---

## 4. Articles Index (`GET /articles`)

### A-01: Daftar Artikel 1 Kolom Penuh (`3.640px`)
- **Lokasi:** Articles Index / `.article-grid`, `resources/views/articles/index.blade.php` (baris 48–78), `public/css/article.css` (baris 191–210).
- **Diagnosis Visual:** Tujuh kartu artikel ukuran penuh ditumpuk vertikal 1 kolom sehingga scroll terasa panjang.
- **Solusi Desain Konkret:** Pertahankan `.article-card-featured` sebagai kartu penuh di atas, lalu ubah kartu berikutnya di `<= 767.98px` menjadi kartu list horizontal kompak (thumbnail `96×96px` di kiri, meta + judul di kanan).
- **Dampak Visual:** **Medium Polish**

### A-02: Filter Artikel Belum Memiliki Pengaman Scroll Horizontal
- **Lokasi:** Articles Index / `.article-filters`, `resources/views/articles/index.blade.php` (baris 36–46), `public/css/article.css` (baris 624–627).
- **Diagnosis Visual:** Jika jumlah kategori bertambah, tombol filter akan turun ke baris kedua secara tidak seimbang.
- **Solusi Desain Konkret:** Set `flex-wrap: nowrap; overflow-x: auto; scrollbar-width: none;` pada `.article-filters` di `<= 575.98px`.
- **Dampak Visual:** **Minor**

---

## 5. Article Detail (`GET /articles/{article}`)

### AD-01: Bug Flex-Basis Menciptakan Ruang Kosong `~280px` di Dalam Kotak CTA Bawah
- **Lokasi:** Article Detail / `.article-detail-cta`, `resources/views/articles/show.blade.php` (baris 44–53), `public/css/article.css` (baris 536–538 & 663–671).
- **Diagnosis Visual:** Kotak CTA dark navy di bawah artikel memiliki ruang kosong sangat tinggi (`~280px`) antara judul dan tombol `"Contact Our Team ->"`. Penyebabnya: `.article-detail-cta-copy` memakai `flex: 1 1 420px;`, yang saat berubah menjadi `flex-direction: column` di `<= 767.98px` membuat `flex-basis: 420px` menjadi **tinggi minimum 420px**.
- **Solusi Desain Konkret:** Di `@media (max-width: 767.98px)` dalam `article.css`, tambahkan:
  ```css
  .article-detail-cta-copy {
      flex: 0 0 auto;
      width: 100%;
  }
  ```
- **Dampak Visual:** **High Visual Impact**

### AD-02: Judul Hero Menyisakan 1 Kata Yatim (*Orphan Word*) di Baris Terakhir
- **Lokasi:** Article Detail / `.article-detail-hero h1`, `resources/views/articles/show.blade.php` (baris 33), `public/css/article.css` (baris 605–609).
- **Diagnosis Visual:** Judul terpecah dengan 1 kata sendirian (`"Work"`) di baris ke-3.
- **Solusi Desain Konkret:** Tambahkan `text-wrap: balance;` pada `.article-detail-hero h1` dan `.article-hero h1`.
- **Dampak Visual:** **Minor**

---

## 6. Shared Chrome (`Navbar` & `Footer`)

### SC-01: Footer Mobile Sangat Tinggi (~900px) Akibat 1 Kolom Vertikal Penuh
- **Lokasi:** Shared Footer, `resources/views/partials/footer.blade.php` (baris 8–68), `public/css/responsive.css` (baris 1258–1282).
- **Diagnosis Visual:** Kolom `Company`, `Products`, dan `Contact` ditumpuk 1 kolom penuh dengan `min-height: 44px` per link.
- **Solusi Desain Konkret:** Susun kolom `Company` dan `Products` berdampingan dalam grid 2 kolom di `<= 767.98px`, sedangkan `Brand` di atas dan `Contact` di bawah tetap lebar penuh.
- **Dampak Visual:** **Medium Polish**
