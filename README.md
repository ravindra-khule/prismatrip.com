# PrismaTrip Product Page

A single-page marketing site for the PrismaTrip booking system — plain HTML, no
build step, no dependencies. It lives on its own domain and links to the live
booking app (`https://booking.prismadot.com`) as the product demo.

## Files

```
index.html            the whole page (markup + embedded CSS + ~30 lines of JS)
assets/
  Final-logo.png      source logo artwork (1660×608, white background)
  logo.png            full logo — header + footer (shown inside a white chip)
  logo-icon.png       cropped scene icon — favicon
  apple-touch-icon.png  iOS home-screen icon (same crop, 180×180)
  og-image.png        1200×630 social-share image (logo card on navy)
  hero-mockup.png     custom brand illustration — sunset travel panorama (hero)
  demo-mockup.png     custom brand illustration — journey map (demo band)

The two images are hand-built SVG scenes in ../mobile-test/product-scenes.html,
rendered by `node capture-scenes.js` (Playwright). Edit the SVG and re-run to
update them. Image tags carry ?v=N query params — bump the number whenever an
asset is replaced so browsers fetch the new file.
.htaccess             HTTPS redirect (commented until SSL is on), security
                      headers, cache rules, dotfile protection
```

## Preview locally

Open `index.html` directly in a browser — it works from the filesystem
(the mockup screenshots intentionally fall back to a CSS placeholder until
`assets/hero-mockup.png` exists).

## Domain

The page is configured for **prismatrip.com**: canonical URL, `og:url`,
`og:image` and both `mailto:` links (`info@prismatrip.com`). If the final
domain changes, find-replace `prismatrip.com` across `index.html`.

Demo links to `https://booking.prismadot.com` are intentional — do not replace.

## Deploying (Hostinger shared hosting)

1. hPanel → **Add Website** → add the new domain; point its DNS at Hostinger.
   Hostinger creates an isolated docroot (usually
   `domains/<new-domain>/public_html/`).
2. Enable the free SSL certificate for the domain and wait for it to issue.
3. Upload `index.html`, `assets/` and `.htaccess` into that docroot
   (File Manager or SFTP). Nothing else — no PHP, no `.env`.
4. Once HTTPS works, uncomment the "Force HTTPS" block in `.htaccess`.
5. Verify `https://<new-domain>/` and `https://www.<new-domain>/` load,
   the favicon shows, and the demo buttons reach `booking.prismadot.com`.

## Adding screenshots later

- `assets/hero-mockup.png` (~1200×800, e.g. the admin dashboard or booking
  wizard at 1440×900 browser size) — both mockup frames already reference it;
  the CSS placeholder disappears automatically once the file exists.
- `assets/og-image.png` (1200×630) — referenced by the `og:image` meta tag.

## Editing

- Colors/fonts are CSS variables at the top of the `<style>` block. The
  palette follows the PrismaTrip logo: `--primary: #1faa5f` (Trip green),
  `--navy: #0d2038` (dark sections), `--navy-2: #16345e` (accents),
  `--orange: #f2991f` (sunset/balloon), `--beige: #fdf4e3` (warm cream band).
  Font is Inter via Google Fonts.
- Section copy is plain HTML; each feature card is a `.feature-card` div.
- Animations included:
  - `.reveal` + IntersectionObserver scroll-reveal (`data-delay="1..8"` staggers)
  - hero entrance fade-ups, floating/3D-tilting mockups (`.tilt`, mouse-driven,
    desktop only), animated red glow + grid background
  - gradient shimmer on the hero headline word (`.accent`)
  - count-up hero stats (`data-count` on the `<strong>`)
  - nav link underline on hover, bouncing scroll hint, scroll progress bar
    (`#scrollProgress`), back-to-top button (`#toTop`)
  - feature icon color-pop on card hover, step-number pop, animated `→`
    connectors, integrations marquee (pauses on hover), checkmark draw in the
    demo list, shimmer sweep across the CTA band
- `prefers-reduced-motion` disables all animation (JS honors it too).
