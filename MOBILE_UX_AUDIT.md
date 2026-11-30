# Mobile UX Audit & Optimization Plan (`360x800` & `390x844`)

**Audit Method & Transparency Note:**
- Completed full source audit across all Blade layouts/views (`resources/views/**/*.blade.php`), stylesheets (`public/css/style.css`, `public/css/responsive.css`, `public/css/product-detail.css`, `public/css/article.css`), and frontend scripts (`public/js/script.js`, `public/js/product-gallery.js`).
- **Live Browser Status:** Automated Chrome DevTools connection failed during Phase 1 (`DevToolsActivePort` not found at `C:\Users\IT-BO\AppData\Local\Google\Chrome\User Data\DevToolsActivePort`). Every finding below is verified directly from the CSS cascade, HTML markup, and JS DOM logic in the repository. Live verification at `360x800px`, `390x844px`, and `1280x800px` will be executed in Phase 2 once Chrome remote debugging is enabled (or via browser check).
- **Desktop Preservation Constraint:** All proposed CSS changes target mobile viewports (`< 768px` / `< 576px` / `< 480px`) or convert desktop-sized mobile leaks into mobile-first fluid `clamp()` / scoped `@media` rules so desktop layouts (`>= 768px` and `>= 992px`) remain visually identical.

---

## Executive Summary by Checklist Area

| Area | Severity | Key Bottlenecks Found |
|---|---|---|
| **1. Viewport & Horizontal Overflow** | High | `responsive.css` loads after `style.css` and overrides `.banner-slider` to `220px` height; `html` lacks `overflow-x: clip`; `.detail-table` / article tables lack scroll wrappers; `.row` negative margins + container edge risks; long strings (`footer-contact`, specs) lack uniform wrapping. |
| **2. Margins & Padding (Spacing Rhythm)** | High | Multiple sections leak desktop vertical padding/margins into mobile (`70px`–`100px` on `.why-us-section`, `.recent-articles-section` with `margin-top: 70px` + `padding: 70px 0`), while `.article-detail-hero` reserves `520px` height below a `51px`/`65px` navbar mismatch. |
| **3. Typography & Readability** | High | Body/card copy drops to `10.4px`–`15px` (`0.65rem` on `.about-stat span`, `11px` on catalog card buttons, `13.5px` on footer links, `14px` on `why-us` / article cards, `14.83px` on `.detail-description`, `15px` on `.product-cta-banner p`). Mobile headings jump to `42px`–`50px` (`--about-type-display`, `--why-us-font-display`, `.partners-headline`). |
| **4. Touch Targets & Floating CTA** | Critical | Numerous controls fall well below `44x44px`: `.catalog-card-btn` (`~33px`), `.footer-links a` (`~18px` with `5px` gap), `.footer-social a` (`32x32px`), `.contact-social-icons a` (`34x34px`), `.partner-product-carousel-controls button` (`36x36px`), `.article-filter` (`~37px`), `.recent-articles-view-all` (`~35px`), `.gallery-zoom-button` (`40x40px`), `.product-gallery-control` (`40x40px`), `.navbar-toggler` at `<=480px`, `.back-to-partners` / `.office-directions-link`. `.floating-whatsapp` (`50x50px` fixed bottom-right) overlaps `.footer-back-top` and bottom CTAs. |
| **5. Navigation, Grids & Forms** | Critical | **Catalog search input** `.products-search-field input` is `0.95rem` (`15.2px` `< 16px`), triggering iOS auto-zoom. **Product catalog `.catalog-grid`** collapses to **1 column** at `<= 420px` (hitting both `360px` and `390px` phones), and **Home partner product carousel** forces `grid-auto-columns: 100%` at `<= 480px`. **Mobile navbar** suffers 5 conflicting height/logo overrides across `style.css` + `responsive.css`, lacks Escape/scroll-lock handling, has a bare unlabelled hamburger, and shows dark-on-dark active link text inside `.navbar--hero` before scroll. |

---

## Detailed Audit Findings & Proposed Fixes

### Group A: Global Base, Typography, & Overflow Guardrails

#### 1. Cascade Conflict Between `style.css` and `responsive.css`
- **Files:** `resources/views/home.blade.php:9`, `resources/views/products/index.blade.php:5`, `resources/views/products/show.blade.php:6`, `resources/views/articles/index.blade.php:5`, `resources/views/articles/show.blade.php:6`, `public/css/responsive.css:136-139, 315-503`
- **Issues Found:**
  - Every page loads `css/responsive.css` **after** `css/style.css`. Legacy rules inside `responsive.css` (`136-139`, `315-503`, `662-665`) unintentionally overwrite newer sections at the bottom of `style.css`.
  - Specifically, `responsive.css:136-139` sets `.banner-slider { height: min(46.25vw, calc(100vh - 80px)); min-height: 220px; }`, collapsing the mobile hero on `360px`–`390px` viewports from `100svh` down to `220px` and clipping `.hero-copy` text/buttons.
  - `responsive.css:379-489` overrides `.navbar` height down to `51px`, applies `rgba(255, 255, 255, 0.4)` transparency, and overrides `.logo` / `.logo-image` offsets after `style.css`.
  - `responsive.css:662-664` forces `.about-section-title` to `var(--about-type-display)` (`~41.88px`) on mobile instead of scaling smoothly.
- **Proposed Fix:**
  - Cleanly consolidate or scope the conflicting legacy overrides in `public/css/responsive.css` so they do not clobber `.hero-section .banner-slider`, `.navbar`, or `.about-section-title`. Keep `.container` horizontal padding strictly at `>= 16px` (`1rem`) on all mobile viewports (`< 576px`).

#### 2. Root Overflow Containment & Word Wrapping
- **Files:** `public/css/style.css:34-55`, `public/css/product-detail.css:27-31`, `public/css/article.css:29-34`
- **Issues Found:**
  - `html` does not declare `overflow-x: clip` (only `body` in `style.css:42` has `overflow-x: hidden`, and `product-detail.css` / `article.css` omit horizontal overflow guards), allowing wide descendants or negative `.row` margins (`responsive.css:259-262`) to cause sideways scrolling on iOS/Android.
  - Long tokens (email addresses, specs, table cells, article headings) do not uniformly have `overflow-wrap: break-word`.
  - Base body font size is left at browser default without an explicit `16px` (`1rem`) minimum baseline across `.product-detail-page`, `.article-section`, and home body paragraphs (many body copy classes are `13.5px`–`15px`).
- **Proposed Fix:**
  - Enforce `html { overflow-x: clip; }`, `body { font-size: 1rem; line-height: 1.5; overflow-x: clip; }`, and add `overflow-wrap: break-word` on card titles, descriptions, addresses, and contact/footer links.
  - Normalize mobile body copy classes (`14px`–`15px` paragraphs/descriptions/cards) up to `16px` (`1rem`) below `768px` while leaving desktop typography untouched.

---

### Group B: Header, Mobile Navigation Drawer, Footer, & Floating WhatsApp

#### 3. Mobile Navbar Height, Transparency, Active Link Contrast, & Menu UX
- **Files:** `resources/views/partials/navbar.blade.php:26-103`, `public/css/style.css:87-156, 1844-1905, 2169-2171, 2189-2435, 2734-2817, 2985-3051`, `public/css/responsive.css:82-129, 315-503, 568-578`, `public/js/script.js:282-322, 402-415`
- **Issues Found:**
  - **Conflicting heights/logos:** Five breakpoints (`992px`, `768px`, `576px`, `480px` across two files) fight over `.navbar` height (`51px` to `70px`), container `max-height`, and `.logo-image` (`top`/`left`/`width`), misaligning the logo and toggler on `360px` / `390px`.
  - **Bare Hamburger & Sub-44px Toggler:** `navbar-toggler` at `<= 480px` (`style.css:3008-3011`) shrinks to `padding: 5px` (touch height `< 44px`), has a faint `box-shadow` focus state (`style.css:2223`) after `outline: none`, and gives no accessible/visible cue on mobile beyond the icon.
  - **Active Link Contrast Bug on Home Drawer:** `style.css:2169-2171` gives `.navbar--hero:not(.scrolled) .navbar-collapse` a dark background `rgba(4, 46, 82, 0.97)`, while `style.css:2311-2315` sets `.navbar-nav .nav-item.active .nav-link` to `color: var(--brand-ink) !important` (`#022e54` dark text on dark navy background).
  - **Drawer Usability & Layering:** `.navbar` sets `contain: layout;` (`style.css:98, 2194`), mobile menu open state does not lock background body scroll, `Escape` key does not close the menu, and `nav-item:nth-child(6)` (`Contact`) has no staggered delay rule while items `1`–`5` delay up to `0.5s` (`style.css:2354-2368`).
- **Proposed Fix (Mobile `< 992px` only):**
  - Unify mobile `.navbar` into one clean rule at `min-height: 60px; height: 60px;` with centered `>= 44x44px` `.navbar-toggler` button (plus visible `:focus-visible` outline meeting `>= 3:1` contrast and subtle `"Menu"` text or crisp bordered pill button so it stays discoverable without crowding the logo).
  - Fix `.navbar-collapse` below `992px`: solid high-contrast white panel (`#ffffff` with subtle border/shadow, dark navy `#022e54` text + clear active state pill) across ALL pages so contrast is always > 10:1 regardless of scroll position; remove `contain: layout` on `.navbar` / `.navbar-collapse` when dropdown is open so nothing clips; set consistent vertical link touch height `>= 48px` with `8px` gap between items.
  - Update `public/js/script.js` (`initMobileMenu`) to close the menu on `Escape` (returning focus to `.navbar-toggler`), and toggle a lightweight `nav-open` scroll-lock class on `body` using Bootstrap's `shown.bs.collapse` / `hidden.bs.collapse` events so background scrolling is prevented while the drawer is open.

#### 4. Inner Pages Sticky/Fixed Navbar (`products` & `articles`)
- **Files:** `resources/views/partials/navbar.blade.php:6-24`, `public/css/article.css:36-135, 589-613`, `public/css/style.css:158-228, 5851-5875`
- **Issues Found:**
  - On `articles/index` & `articles/show`, navbar uses `.navbar.fixed-top`, while `article.css:590-613` uses hardcoded `margin-top: 70px` (`<=768px`) / `margin-top: 65px` (`<=576px`), mismatched against the `51px` navbar height caused by `responsive.css:457` (leaving an unwanted gap or shift).
  - On `products/index` & `products/show`, `.navbar--catalog` uses `position: sticky`, which keeps layout flow clean, except `responsive.css` drops its height to `51px` on `<= 480px` and lowers backdrop opacity.
- **Proposed Fix:**
  - Standardize mobile navbar height to `60px` (`calc(3.75rem)`) across all routes and match `.article-hero` / `.article-detail-hero` `margin-top: 60px` on `< 992px` (or switch articles to the same `navbar--catalog` sticky pattern if appropriate, keeping desktop `>= 992px` unchanged).

#### 5. Footer Touch Targets, Spacing, & Floating WhatsApp Overlap
- **Files:** `resources/views/partials/footer.blade.php:5-81`, `resources/views/partials/floating-whatsapp.blade.php:1-10`, `public/css/style.css:1645-1820, 3134-3179`
- **Issues Found:**
  - `.footer-social a` is `32x32px` (`style.css:1688`), failing `44x44px`.
  - `.footer-links li` has only `margin-bottom: 5px` and `.footer-links a` (`13.5px`) has no padding, yielding `~18px` touch height with `< 8px` spacing between links.
  - `.footer-contact a` and `.footer-back-top` are `13.5px` without `44px` touch area; `.footer-contact li` wraps addresses/emails closely.
  - `.floating-whatsapp` (`style.css:3166-3179`) sits `right: 20px; bottom: 30px;` at `50x50px` (`z-index: 1100`). At the bottom of the Home page, it directly covers `.footer-back-top` on the right side of `.footer-bottom-inner` and sits near contact links.
- **Proposed Fix (Mobile `< 768px`):**
  - Increase `.footer-social a` to `44x44px` with `10px` gap.
  - Give `.footer-links a`, `.footer-contact a`, and `.footer-back-top` `display: inline-flex; align-items: center; min-height: 44px; font-size: 15px`–`16px;` with `>= 8px` vertical rhythm (`gap: 4px` / `margin-bottom: 4px`), and add `overflow-wrap: anywhere` on `.footer-contact li` / `a`.
  - Add extra `padding-bottom: 84px;` to `.footer-bottom` on `< 768px` (on pages with floating WhatsApp) and position `.floating-whatsapp` cleanly (`right: 16px; bottom: 16px; width: 48px; height: 48px;` with `env(safe-area-inset-bottom)`) while stacking `.footer-bottom-inner` left-aligned so "Back to top" and copyright text are never obscured by the floating button.

---

### Group C: Home Page Sections (`resources/views/home.blade.php`, `public/css/style.css`, `public/css/responsive.css`)

#### 6. Hero Banner Slider & CTA (`home.blade.php:55-124`)
- **Files:** `public/css/style.css:1907-2172`, `public/css/responsive.css:132-162, 419-502`
- **Issues Found:**
  - `responsive.css:137` shrinks `.banner-slider` to `220px` on `360px` phones, breaking the entire above-the-fold hero layout and clipping `.hero-copy`.
  - Even without `responsive.css` overriding height, `.banner-slide:first-child .hero-copy h1` (`clamp(1.95rem, 8.5vw, 2.65rem)`) and `.hero-copy p` sit centered (`top: 50%`) over an image with `width: 78%; left: 8%;` — when `.hero-eyebrow` + multi-line `h1` + 2-line `p` + `.hero-cta` stack vertically on `360px`, the bottom `.hero-cta` sits very close to `.banner-nav-btn` (`bottom: 24px`) and `.banner-progress` (`bottom: 43px`).
  - `.banner-nav-btn` at `<= 480px` drops to `30x30px` in `style.css:3052` (and `42x42px` in `style.css:2152` — both `< 44x44px` unless `responsive.css:574` rescues it above `480px`), while `.banner-progress-bar` is only `3px–5px` tall with zero vertical touch padding (`< 44px`).
- **Proposed Fix (`< 768px`):**
  - Remove the broken `220px` `responsive.css` override on `.hero-section .banner-slider` and size mobile `.banner-slider` deliberately (`min-height: clamp(460px, 72svh, 580px); height: auto;` with `padding: 88px 0 88px` flex positioning for `.hero-copy` on mobile so hero text NEVER clips or collides with the `60px` fixed navbar or bottom slide controls!).
  - Scale `.hero-copy h1` cleanly with `clamp(1.75rem, 7vw, 2.5rem)` (`line-height: 1.15`), `.hero-copy p` to `1rem` (`16px`, `line-height: 1.5`), and give `.hero-copy` full readable width (`left: 16px; right: 16px; width: auto;` matching container `16px` gutter).
  - Ensure `.banner-nav-btn` stays `>= 44x44px` on all mobile sizes (`min-width: 44px; min-height: 44px;`) and add vertical hit padding (`padding: 16px 0;` transparent click box around `.banner-progress-bar` pseudo/visual track) with `>= 8px` gap.

#### 7. About Section & Client Logos (`home.blade.php:127-263`)
- **Files:** `public/css/style.css:2531-2733, 4098-4460`, `public/css/responsive.css:223-256, 600-665`
- **Issues Found:**
  - `responsive.css:663` forces `.about-section-title` to `41.88px` (`var(--about-type-display)`) on `360px` phones.
  - `.about-stat span` uses `0.65rem` (`10.4px`) with `white-space: nowrap` (`style.css:2663-2668`), failing readability on mobile.
  - `.clients-mode-link` ("See all clients" / "Back to carousel") is `0.75rem` (`12px`) with `padding: 0` (`~18px` tall `< 44px` touch target).
  - `.clients-static` (`style.css:4435-4439`) fits 3 logos per row on `360px` cleanly (`92px` wide), which is actually nice, though container padding adds extra outer padding inside `.clients-showcase` (`style.css:4414` `padding: 1rem 0.85rem` nested inside `.container` `16px` padding = `30px` double-indent!).
- **Proposed Fix (`< 768px`):**
  - Scale `.about-section` vertical padding to `44px 0` (`clamp(2.75rem, 6vw, 4rem) 0`) and `.about-section-title` to `clamp(1.65rem, 6.5vw, 2.25rem)`.
  - Bump `.about-stat span` from `0.65rem` to `0.875rem` (`14px`) with `white-space: normal` so stats never overflow `360px` boxes; ensure `.about-panel-sub`, `.about-purpose-text`, and `.about-purpose-list li` stay `1rem` (`16px`).
  - Give `.clients-mode-link` `min-height: 44px; padding: 8px 12px; font-size: 0.9375rem;` and remove double horizontal box padding on `.clients-showcase` on mobile (`padding: 1rem 0 0.5rem;`).

#### 8. Partners Brand Panel, Product Carousel, & Trust Points (`home.blade.php:266-418`)
- **Files:** `public/css/style.css:5400-5620, 5886-6000, 6124-6738`
- **Issues Found:**
  - **Oversized Fixed Headings:** `.partners-eyebrow` is fixed `1.618rem` (`~26px`) and `.partners-headline` is fixed `2.618rem` (`~42px`) on mobile (`style.css:6143, 6167`).
  - **One-Column Carousel Cards on Phones:** At `@media (max-width: 480px)` (`style.css:5962-5968`), `.partner-product-grid` sets `grid-auto-columns: 100%;` showing only 1 giant card at a time on `360px`/`390px` instead of a crisp 2-up mobile grid/carousel (`calc((100% - 10px) / 2)` or peek `calc(82%)` / 2-column grid).
  - **Carousel Arrows & Controls Too Small / Overlapping:** `.partners-section .partner-product-carousel-controls button` is `36x36px` (`style.css:6628-6631`, `< 44x44px`), tucked awkwardly at `inset: 50% -8px auto` over `.partner-product-carousel` (`padding: 0 1.2rem`) where arrows overlap card borders on `360px` screens.
  - **2-Column Partner Selectors & Trust Points:** `.partners-brand-selectors` collapses cleanly to 2 columns (`height: 64px`) — good! `.partners-trust-points` is `2x2` grid below `992px`, though at `360px` each column is only `~164px` wide with a vertical divider (`style.css:6666`), making `"Guaranteed Authentic Products"` wrap into 3–4 cramped lines inside `12px`-padded columns.
- **Proposed Fix (`< 768px`):**
  - Use `clamp()` for `.partners-eyebrow` (`clamp(1rem, 3.8vw, 1.35rem)`) and `.partners-headline` (`clamp(1.65rem, 6.5vw, 2.35rem)`), and `.partners-description` at `1rem` (`16px`).
  - On `< 768px` (including `360px` & `390px`), switch `.partner-product-grid` to show **2 cards side by side** (`grid-auto-columns: calc((100% - 12px) / 2);`) or an explicit 2-column scroller with clean card image aspect ratio and legible title (`14px`–`15px`), so browsing partners' products feels compact and fast instead of one massive card per screen!
  - Make `.partner-product-carousel-controls button` `44x44px` (`gap: 10px`) and on `< 576px` place prev/next controls cleanly in `.partner-product-showcase-actions` (next to "Browse full catalog", `min-height: 44px`) instead of floating over the 2-column product thumbnails, removing the narrow `1.2rem` horizontal carousel inset so cards get full width!
  - At `<= 479.98px`, stack `.partners-trust-points` cleanly (`1` column horizontal row cards or spacious `2` columns without squeezed left padding).

#### 9. Why Choose Us, CTA Strip, Gallery, & Recent Articles (`home.blade.php:421-632`)
- **Files:** `public/css/style.css:3531-4096, 4687-4773`, `resources/views/home.blade.php:507-572, 590-630`
- **Issues Found:**
  - **Oversized Heading:** `.why-us-section` sets `--why-us-font-display: clamp(3.125rem, 5vw, 3.625rem)` -> minimum **`50px`** on `360px`!
  - **Sub-16px Copy & Sub-44px Links:** `.value-card p`, `.why-us-intro .section-intro`, `.recent-article-body p` are `14px`–`15px` (`< 16px`); `.why-us-trust-note` and `.recent-articles-view-all` (`padding: 7px 16px`) are `< 44px` tall.
  - **Excessive Whitespace:** `.why-us-section` (`70px 0`), `.recent-articles-section` (`padding: 70px 0; margin-top: 70px` = `140px` combined gap on `<=768px`!), `.gallery-section` (if `responsive.css` wasn't overriding `200px`, or spacing between sections).
  - **Gallery Grid & Zoom Button:** Gallery uses `col-sm-12 col-md-6 col-lg-4` -> 1 huge vertical stack of photos on phones (`360px`–`575px`), taking huge vertical scroll, and `.gallery-zoom-button` is `40x40px` (`< 44x44px`), `#galleryModal .btn-close` is `< 44x44px`.
  - **CTA Strip Subtle Slop Note (`antislop-ui` Background Grid):** `.why-us-section .cta-strip` (`style.css:3773-3779`) applies a `12px 12px` CSS background grid; can be kept clean as a solid navy gradient on mobile/all breakpoints unless desired.
- **Proposed Fix (`< 768px`):**
  - Scale `--why-us-font-display` down on mobile (`clamp(1.85rem, 7vw, 3.625rem)`), and set `.value-card p`, `.why-us-intro .section-intro`, and `.recent-article-body p` to `1rem` (`16px`).
  - Normalize home section vertical padding to `44px 0` (`2.75rem 0`) on `< 768px`, and remove the redundant `margin-top: 70px` on `.recent-articles-section` (keep `margin-top: 0; padding: 48px 0;`).
  - Make `.why-us-trust-note` and `.recent-articles-view-all` `min-height: 44px;` with `>= 8px` spacing.
  - Convert `.gallery-section .row` on mobile (`360px`–`575px`) to a balanced **2-column photo grid** (`row-cols-2` / `grid-template-columns: repeat(2, 1fr)` with `gap: 12px` below `576px`, preserving `col-md-6 col-lg-4` on `>= 768px`), and make `.gallery-zoom-button` + `#galleryModal .btn-close` `44x44px` (`min-width: 44px; min-height: 44px;`).

#### 10. Contact / Find Us Section (`home.blade.php:635-782`)
- **Files:** `public/css/style.css:1341-1643`
- **Issues Found:**
  - `.row.g-5` (`48px` gap) + `.contact-section { padding: 100px 0 }` (unless overridden by `responsive.css`).
  - `.contact-side` stays `align-items: flex-end;` (`style.css:1371`) with `max-width: 320px`, pushing contact info off-left on `390px`–`767px` tablets/phones instead of filling width cleanly.
  - `.office-directions-link` (`~20px` height) and `.contact-social-icons a` (`34x34px`) fail the `44x44px` minimum tap target requirement.
  - `.office-address` is `14.5px` (`< 16px`).
- **Proposed Fix (`< 992px` / `< 768px`):**
  - Set `.contact-section { padding: 48px 0; }` on `< 768px`, `.contact-side { align-items: stretch; } .contact-side .contact-list, .contact-side .contact-social { max-width: 100%; }`.
  - Bump `.office-address` to `1rem` (`16px`) and add `overflow-wrap: break-word`; increase `.office-directions-link` (`min-height: 44px; padding: 8px 4px;`) and `.contact-social-icons a` (`width: 44px; height: 44px; gap: 12px;`).

---

### Group D: Products Catalog Page (`resources/views/products/index.blade.php`, `card.blade.php`, `public/css/product-detail.css`)

#### 11. Search Bar Input Zoom (`< 16px`), Filter Drawer Height, & Card Grid (`360px` / `390px`)
- **Files:** `resources/views/products/index.blade.php:27-149`, `resources/views/products/partials/card.blade.php:1-38`, `public/css/product-detail.css:486-620, 677-1208, 1515-1568`
- **Issues Found:**
  - **CRITICAL — iOS Safari Auto-Zoom on Search Input:** `.products-search-field input` has `font-size: 0.95rem` (`15.2px` `< 16px`, line `876`), causing iOS Safari to zoom the entire page when tapping the search box. Also `.products-search-clear` is tiny `0.82rem` text (`< 44x44px` tap target).
  - **CRITICAL — Single-Column Product Cards on Phones (`360px` & `390px`):** `product-detail.css:1200-1203` sets `@media (max-width: 420px) { .catalog-grid { grid-template-columns: minmax(0, 1fr); } }`, directly impacting both `360px` and `390px` phones and producing the tedious "1 product per row" scroll!
  - **CRITICAL — Sub-44px Squished Card Buttons:** `.catalog-card-btn` uses `font-size: 11px; padding: 8px 5px;` (`~33px` tall `< 44px`) with `gap: 6px` (`< 8px`) inside `.catalog-card-actions` (lines `578-598`). In a 2-column grid at `360px` (`~158px` card width), placing two tiny side-by-side buttons (`Request Price` + `View Details`) wraps awkwardly and fails tap targets.
  - **Tall Uncollapsed Filter Sidebar on Mobile:** On `< 768px`, `.products-filter-sidebar` expands vertically at the very top (lines `1159-1176`), taking `~280px–340px` above the search bar & first product.
  - **Other Touch Targets & Body Sizes:** `.back-to-partners` (`~18px` tall), `.products-brand-details` (`~36px` tall), `.product-cta-banner p` (`15px`), `.catalog-card-spec` (`13px`).
- **Proposed Fix (`< 768px`, preserving 4-column desktop & `252px` sidebar intact):**
  - Change `.products-search-field input` to `font-size: 1rem;` (`16px`) on all screens (zero iOS zoom!), and give `.products-search-clear` `min-width: 44px; min-height: 44px; display: inline-flex; align-items: center; justify-content: center;`.
  - Keep `.catalog-grid` at **2 columns** down to `320px` (`grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px;` on `< 768px`), removing the `<= 420px` 1-column rule! Only stack to 1 column on ultra-narrow `< 320px`.
  - Inside 2-column mobile product cards (`< 576px`), make `.catalog-card-image { height: 124px; }`, `.catalog-card-body { padding: 12px; gap: 6px; }`, `.catalog-card-title` legible (`14px`–`15px`, 2-line clamp), `.catalog-card-spec` readable, and **stack `.catalog-card-actions`** vertically (`flex-direction: column; gap: 8px;`) OR keep `Request Price` as the single clean `min-height: 44px; font-size: 13px;` full-width CTA button while `.catalog-card-cover-link` + card title handles `View Details` (or stack both at `44px` if hiding the secondary button isn't preferred; making `View Details` subtle text/hidden or full `44px` stacked ensures `100%` of buttons meet `>= 44x44px` & `>= 8px` gap!).
  - Convert `.products-filter-sidebar` on `< 768px` into compact horizontal-wrapping pills (or a native `<details>` / collapsible filter drawer closed or compact 2-col chip bar above results) with `min-height: 44px` checkboxes/chips so products appear immediately above the fold after the search bar!
  - Increase `.back-to-partners` and `.products-brand-details` to `min-height: 44px; display: inline-flex; align-items: center;` and normalize `.products-brand-section + .products-brand-section` spacing on mobile (`margin-top: 36px; padding-top: 28px;`).

---

### Group E: Product Detail Page (`resources/views/products/show.blade.php`, `public/css/product-detail.css`, `public/js/product-gallery.js`)

#### 12. Gallery Controls, Specs Table Overflow, Brand Bar, & Copy Sizing
- **Files:** `resources/views/products/show.blade.php:16-165`, `resources/views/products/partials/section-content.blade.php:1-22`, `public/css/product-detail.css:109-250, 326-360, 1211-1568`, `public/js/product-gallery.js:68-76`
- **Issues Found:**
  - **Sub-44px Gallery Controls (`<= 575.98px`):** `--gallery-control-size` shrinks to `40px` (`product-detail.css:203`).
  - **Image Stage Overflow/Cropping:** `.product-overview .product-gallery-slide img` forces `min-height: 280px` (`line 1260`) inside `.product-gallery-stage` (`aspect-ratio: 1 / 1`), which on `360px` (`~290px` inner stage) leaves almost no breathing room for padding or thumbnail strip.
  - **Thumbnail Swipe Accidental Trigger:** `product-gallery.js:69-76` binds `pointerdown`/`pointerup` to the outer `.product-gallery` wrapper instead of `.product-gallery-stage`, so scrolling thumbnails horizontally can accidentally switch slides.
  - **Table Overflow Risk & Sub-16px Description:** `.detail-table` (`product-detail.css:326-343`) is not wrapped in a scroll container and has `th { width: 30%; }` without `overflow-wrap: anywhere` on `th, td` — wide values or specs push past `360px`. `.detail-description` is `calc(24px / 1.618)` = `14.83px` (`< 16px`), and `.detail-list` lacks explicit `1rem` size.
  - **Brand Bar Link Target:** `.product-brand-bar-link` (`View more ->`, line `1437`, `1560`) is inline text with no `44px` height, and on `<= 480px` `.product-cta-banner` uses `padding: 28px 24px` (`40px` total side inset from edge).
- **Proposed Fix (`< 768px`, desktop layout unchanged):**
  - Keep `--gallery-control-size: 44px;` on mobile (`< 576px`), remove `min-height: 280px` on `.product-overview .product-gallery-slide img` below `576px` (`min-height: 200px`), and bind touch swipe events in `public/js/product-gallery.js` exclusively to `.product-gallery-stage` with vertical-axis tolerance.
  - Set `.detail-description` and `.detail-list` to `font-size: 1rem; line-height: 1.6; overflow-wrap: break-word;`.
  - Wrap `.detail-table` in `<div class="detail-table-wrap">` (`overflow-x: auto; max-width: 100%;`) in `section-content.blade.php` AND/OR stack/wrap `.detail-table` cleanly on `< 576px` (`word-break: break-word; overflow-wrap: anywhere;`) so specs never break `360px` width.
  - Give `.product-brand-bar-link` and `.back-to-partners` `min-height: 44px`, and compact `.product-detail-page` / `.detail-card` / `.product-cta-banner` mobile paddings (`16px`–`20px`) with `16px` (`1rem`) body copy and full-width `>= 48px` CTA button on `< 576px`.

---

### Group F: Articles Index & Article Detail (`resources/views/articles/index.blade.php`, `resources/views/articles/show.blade.php`, `public/css/article.css`)

#### 13. Hero Sizing, Category Filter Targets, Article Tables, & CTA Layout
- **Files:** `resources/views/articles/index.blade.php:20-80`, `resources/views/articles/show.blade.php:15-59`, `public/css/article.css:130-289, 338-628`
- **Issues Found:**
  - **Hero Oversizing on Mobile Detail Page:** `article.css:610` sets `.article-detail-hero` `min-height: 520px` on `<= 576px`, pushing the entire article body off the first `800px` viewport. Also `.article-detail-hero h1` has minimum `34px` (`clamp(34px, 5.2vw, 58px)`).
  - **Fixed Header Offset Mismatch:** `article.css:591, 601, 612` uses `margin-top: 70px` / `65px` while `responsive.css` forces `.navbar` to `51px` at `<= 480px`.
  - **Touch Targets `< 44px`:** `.article-filter` (`padding: 8px 16px`, `~37px` tall), `.article-navbar-back` (`padding: 8px 14px`, `~37px` tall), and `.article-detail-back-top` (zero padding, `~20px` tall).
  - **Sub-16px Copy & Wide Rich-Text Tables:** `.article-card-excerpt` (`14px`), `.article-detail-cta p` (`0.95rem` = `15.2px`). `.article-grid` uses `minmax(290px, 1fr)` (safe 1-col at `360px`), while rich-text `<table>` inside `.article-detail-content` lacks responsive `display: block; overflow-x: auto;` containment (`max-width: 100%` alone does not prevent wide HTML tables from expanding width).
- **Proposed Fix (`< 768px`):**
  - Align `.article-hero` and `.article-detail-hero` `margin-top` with unified mobile navbar height (`60px`), reduce `.article-detail-hero` mobile `min-height` to `auto` (`padding: 36px 0 36px;`) and scale `.article-detail-hero h1` with `clamp(1.65rem, 6.5vw, 3.6rem)` (`line-height: 1.2`).
  - Set `.article-filter`, `.article-navbar-back`, and `.article-detail-back` to `min-height: 44px; display: inline-flex; align-items: center;`, with `.article-filters { gap: 10px; }` (`>= 8px`).
  - Set `.article-card-excerpt` and `.article-detail-cta p` to `1rem` (`16px`), `.article-section` mobile padding to `36px 0 52px`, `.article-detail-cta` mobile button width `100%` (`min-height: 48px`), and add `.article-detail-content table { display: block; overflow-x: auto; max-width: 100%; }` plus `@media (prefers-reduced-motion: reduce)` rules.

---

## Phase 2 Execution Order (Pending Your Approval)

Once you approve this plan, I will implement the fixes systematically in 5 clean batches without altering desktop (`>= 768px` / `>= 992px`) appearance:
1. **CSS Cascade & Global Base** (`public/css/style.css`, `public/css/responsive.css`) — neutralize legacy `responsive.css` overrides clobbering `.banner-slider` and `.navbar`, set `overflow-x: clip`, `16px` mobile body baseline, and `overflow-wrap: break-word`.
2. **Navbar Drawer, Footer & Floating WhatsApp** (`navbar.blade.php`, `footer.blade.php`, `script.js`, `style.css`) — unify `60px` mobile navbar, high-contrast mobile menu drawer, Escape + scroll-lock behavior, `>= 44px` footer links/social targets, and non-overlapping floating WhatsApp spacing.
3. **Home Sections & Carousels** (`home.blade.php`, `style.css`) — mobile hero height/clearance, scaled headings (`clamp()`), 2-column mobile gallery & 2-up partner product carousel with `44x44px` controls, compact section rhythm (`40px–56px`), and full-width mobile contact panel.
4. **Products Catalog & Product Detail** (`products/index.blade.php`, `products/partials/card.blade.php`, `products/partials/section-content.blade.php`, `product-detail.css`, `product-gallery.js`) — fix `< 16px` search input iOS zoom, restore 2-column `.catalog-grid` on `360px`/`390px`, `44x44px` card/gallery/filter targets, collapsible/compact mobile filters, and responsive spec table wrapping.
5. **Articles Index & Detail + Verification** (`article.css`, `articles/*.blade.php`) — fix hero height/header offset, `44x44px` filter/back buttons, `16px` copy, table overflow containment, and verify across `360x800`, `390x844`, and `1280x800` + Pest test suite.

Please reply to confirm if you would like me to proceed with **Phase 2** (or let me know if you want any adjustments to the proposed fixes first).
