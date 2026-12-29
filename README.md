# PrismaTrip Product Page

A single-page marketing site for the PrismaTrip booking system   plain HTML, no
build step, no dependencies. It lives on its own domain and links to the live
booking app (`https://demo.prismatrip.com`) as the product demo.

## Files

```
index.html            the whole page (markup + embedded CSS + JS)
privacy.html          Privacy Policy (styles: assets/legal.css)
terms.html            Terms of Service (styles: assets/legal.css)
cookies.html          Cookie Policy (styles: assets/legal.css)
contact.php           contact-form handler   mails submissions (SMTP or mail())
mail-config.example.php  SMTP settings template   copy to mail-config.php on
                      the server (gitignored, holds the mailbox password)
assets/
  Final-logo.png      source logo artwork (1660×608, white background)
  logo.png            full logo   header + footer (shown inside a white chip)
  logo-icon.png       cropped scene icon   favicon
  apple-touch-icon.png  iOS home-screen icon (same crop, 180×180)
  og-image.png        1200×630 social-share image (logo card on navy)
  hero-mockup.png     brand illustration   sunset travel panorama (hero)
  demo-mockup.png     brand illustration   journey map (demo band)

Image tags carry ?v=N query params   bump the number whenever an asset is
replaced so browsers fetch the new file.
.htaccess             HTTPS redirect (commented until SSL is on), security
                      headers, cache rules, dotfile protection
```

## Preview locally

Open `index.html` directly in a browser   it works from the filesystem.
(Each mockup frame also keeps a CSS skeleton fallback that shows if its image
is missing.)

## Domain

The page is configured for **prismatrip.com**: canonical URL, `og:url`,
`og:image` and both `mailto:` links (`info@prismatrip.com`). If the final
domain changes, find-replace `prismatrip.com` across `index.html`.

Demo links point at `https://demo.prismatrip.com`.

## Contact form

The form in the CTA band posts via AJAX to **`contact.php`**, which sends the
message to `info@prismatrip.com` using PHP `mail()` (with the envelope sender
`-finfo@prismatrip.com`, which Hostinger requires for reliable delivery).
Upload `contact.php` next to `index.html` in the docroot   no account or
third-party service needed.

Notes:
- `info@prismatrip.com` must exist as a mailbox in Hostinger for the
  From/envelope sender to pass SPF.
- **Spam?** Plain `mail()` sends unauthenticated   no DKIM signature   so
  some inboxes flag it. For reliable delivery, copy
  `mail-config.example.php` → `mail-config.php` **on the server**, paste the
  mailbox password, and `contact.php` automatically sends via authenticated
  SMTP (DKIM-signed). `mail-config.php` is in `.gitignore`   never commit it.
  If SMTP auth fails the code falls back to unsigned `mail()`   check the
  PHP error log (hPanel → Logs, or `error_log` in the docroot) for
  "PrismaTrip contact.php" entries to see which path was used and why.
- The form degrades to an "email us directly" message if the endpoint fails  
  it just won't deliver.
- Server-side validation + honeypot + header-injection guards are in
  `contact.php`; client-side validation is in the page script.

## Deploying

**prismatrip.com** deploys itself: a merge to `main` (or Actions > deploy > Run
workflow) rsyncs the repo into `public_html/prismatrip/` — a dedicated folder
inside the docroot that the apex's `.htaccess` serves via a rewrite (that
`.htaccess` is a server-only file, not in the repo). Tenant subdomain folders
(`client1/`, `demo/`, `ops/`) live alongside and can never be touched by a
deploy. `mail-config.php` lives inside the folder and is kept. Before each
deploy a tarball of the folder is saved under `~/prismatrip-app/shared/backups/`.

First-time setup on a new domain (manual, once):

1. hPanel → **Add Website** → add the domain; point its DNS at Hostinger.
   Hostinger creates an isolated docroot (usually
   `domains/<new-domain>/public_html/`).
2. Enable the free SSL certificate and wait for it to issue.
3. Upload **`index.html`, `contact.php`, `privacy.html`, `terms.html`,
   `cookies.html`, the whole `assets/` folder, and `.htaccess`** into that
   docroot (File Manager or SFTP). No `.env`, no database.
   The `assets/` folder is required: without it the logo, favicon and both
   illustrations will show as broken/missing.
   Tip: `.htaccess` can be hidden in file dialogs   create it in File Manager
   via "New File" named `.htaccess` and paste the contents.
4. Once HTTPS works, uncomment the "Force HTTPS" block in `.htaccess`.
5. Verify `https://prismatrip.com/` and `https://www.prismatrip.com/` load,
   the favicon shows, the two mockup images render, and the demo buttons
   reach `demo.prismatrip.com`.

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
    desktop only), animated green/orange glow background
  - gradient shimmer on the hero headline word (`.accent`)
  - nav link underline on hover, bouncing scroll hint, scroll progress bar
    (`#scrollProgress`), back-to-top button (`#toTop`)
  - feature icon color-pop on card hover, step-number pop, animated `→`
    connectors, integrations marquee (pauses on hover), checkmark draw in the
    demo list, shimmer sweep across the CTA band
- `prefers-reduced-motion` disables all animation (JS honors it too).
