<!doctype html>
<html lang="en">
  <head>
    @include('partials.head')
  </head>

  <body>
    @yield('navbar')

    @yield('content')

    @yield('footer')

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
      (function () {
        var navCollapse = document.getElementById('navbarNav');
        var navToggler = document.querySelector('.navbar-toggler');
        if (!navCollapse || !navToggler || !window.bootstrap || !window.bootstrap.Collapse) {
          return;
        }

        var closeNav = function (restoreFocus) {
          if (navCollapse.classList.contains('show')) {
            window.bootstrap.Collapse.getOrCreateInstance(navCollapse).hide();
            if (restoreFocus) {
              navToggler.focus();
            }
          }
        };

        navCollapse.addEventListener('show.bs.collapse', function () {
          document.body.classList.add('csj-nav-open');
        });
        navCollapse.addEventListener('hidden.bs.collapse', function () {
          document.body.classList.remove('csj-nav-open');
        });

        document.addEventListener('keydown', function (event) {
          if (event.key === 'Escape') {
            closeNav(true);
          }
        });

        document.addEventListener('click', function (event) {
          if (!navCollapse.classList.contains('show')) {
            return;
          }
          if (!navCollapse.contains(event.target) && !navToggler.contains(event.target)) {
            closeNav(false);
          }
        });

        navCollapse.querySelectorAll('.nav-link').forEach(function (link) {
          link.addEventListener('click', function () {
            closeNav(false);
          });
        });
      })();
    </script>
    <script>
      document.addEventListener('click', function (event) {
        var link = event.target && event.target.closest ? event.target.closest('a[href^="https://wa.me/"]') : null;
        if (!link) {
          return;
        }

        var sourceLabel = link.getAttribute('data-wa-source');
        if (!sourceLabel) {
          if (link.closest('.floating-whatsapp')) {
            sourceLabel = 'floating-button';
          } else if (link.closest('.site-footer')) {
            sourceLabel = 'footer';
          } else if (link.closest('.catalog-card')) {
            sourceLabel = 'product-card';
          } else if (link.closest('.product-summary-actions') || link.closest('.product-cta-banner')) {
            sourceLabel = 'product-detail';
          } else {
            sourceLabel = 'page-cta';
          }
        }

        var brandSlug = link.getAttribute('data-wa-brand') || null;
        var productSlug = link.getAttribute('data-wa-product') || null;
        var pagePath = window.location.pathname + (window.location.search || '');

        if (typeof window.gtag === 'function') {
          window.gtag('event', 'whatsapp_click', {
            event_category: 'engagement',
            event_label: sourceLabel,
            page_path: pagePath,
            brand_slug: brandSlug || undefined,
            product_slug: productSlug || undefined
          });
        }

        var csrfMeta = document.querySelector('meta[name="csrf-token"]');
        var headers = {
          'Content-Type': 'application/json',
          'Accept': 'application/json'
        };
        if (csrfMeta) {
          headers['X-CSRF-TOKEN'] = csrfMeta.getAttribute('content');
        }

        if (typeof window.fetch === 'function') {
          window.fetch({!! json_encode(route('analytics.whatsapp-click', [], false), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}, {
            method: 'POST',
            headers: headers,
            keepalive: true,
            body: JSON.stringify({
              page_path: pagePath.slice(0, 191),
              brand_slug: brandSlug,
              product_slug: productSlug,
              source_label: sourceLabel
            })
          }).catch(function () {});
        }
      });
    </script>

    @stack('scripts')
  </body>
</html>
