# Handoff Documentation — UnitedBeats (`v1.7.0` · 2026-11-15)

## Session `2026-12-01` — No cross-domain forwards: every domain serves its own site (pi / deepseek-v4-pro)

**Owner directive:** "unitedbeats.site must not forward to unitedbeats.org — serve unitedbeats.site." Later: "make net its own page with just a placeholder for now."

- **Root cause (two separate causes found):**
  1. **Live forward (fixed):** `unitedbeats.net` was still on the shared main vhost → the shared WP install (`unitedbeats_wp`, `home=https://unitedbeats.org`) → `redirect_canonical` **301'd `unitedbeats.net/` → `unitedbeats.org/`** (verified before the fix). `.site` was already split onto its own vhost (2026-11-26) with its own WP (`unitedbeats_site_wp`, `home=siteurl=https://unitedbeats.site`).
  2. **Browser-cached 301 (user side):** before the 2026-11-26 split, `.site` was served by the `.org` WP install and forward-cached 301s in browsers (they persist indefinitely). Those need a one-time cache clear — the server no longer sends them.
- **Guard deployed (both installs):** `wp-content/mu-plugins/ub-no-crossdomain-redirect.php` (source: `infra/ub-no-crossdomain-redirect.php`) — refuses any `redirect_canonical` that lands on a *different* United Beats domain; same-domain redirects (www↔apex, https, slug canonicalization) untouched. `php -l` clean both; backups of pre-existing (empty) mu-plugins dirs at `/root/backup-mu-plugins-*.tgz`. **Revert = delete the one file.**
- **Verified after deploy:** `unitedbeats.net/` → 200 serving the site (title "UnitedBeats – United Beats LLC"), `unitedbeats.site/` → 200 (Pressure Circle root), `unitedbeats.org/` → 200 unchanged (Cloudflare). Same-host canonicals preserved on all three (`/index.php` → 301 same-host `/`). Deep paths serve: `.net/lum-10000-haircut/`, `.site/circle/`, `.site/?p=1`, `.site/feed/` all 200. Fresh-browser end-to-end check: `.net` stays on `.net`.
- **Known nuance:** `.net` is a mirror of the `.org` WP content, whose theme-generated links use `home_url` (= `unitedbeats.org`) — page *content links* still point at `.org` (navigation, not redirects). True same-host link mirroring would need a dynamic `option_home`/`option_siteurl` host filter — not deployed (owner call).
- **Root of `.site`** serves the "Pressure Circle" static page (`/var/www/unitedbeats-content/root/`, Muse deploy 2026-12-01, Lum-authorized; vhost comment documents the UNDO).
- **`.net` own page (later same session):** `unitedbeats.net` split off the shared vhost into `sites-available/unitedbeats.net` (static root `/var/www/unitedbeats.net/`, source `net/index.html` + `infra/nginx-site-unitedbeats-net.conf`) — a branded placeholder ("being built out", links to `.org` + `.site`). Shared vhost backed up at `unitedbeats.bak-2026-12-01-net-split` and is now `.org`-only. TLS reuses the `unitedbeats.org` multi-domain cert (covers `.net`+www to 2027-02-26). Verified: `.net`/`www.net` 200 placeholder, `http://.net` → https same-host, `.org`/`.site` unchanged, no cross-domain Location anywhere.

## Latest Session Summary (`2026-11-15`)

- **The $10,000 Haircut & Life-Changing Chair Commission by Lum (`v1.7.0`)**:
  - Built and deployed `wordpress-theme/unitedbeats/lum-commission.php` + styles in `style.css` + WordPress backend hooks in `functions.php`.
  - Live on `https://unitedbeats.org/#lum-chair` (with top HUD `Lum · $10K Chair` pill) and `https://unitedbeats.org/lum-10000-haircut/` (added to Primary menu `term_id=2`).
  - Features all 5 qualification questions for zero-expense-problem billionaires/celebrities seeking Lum (Co-Founder of United Beats, visual artist all the way to math magician with his friend Bob), live-synced **$10,000.00 USD** Private Commission Invoice, `POST /wp-json/unitedbeats/v1/lum-invoice`, WP Admin `Lum $10K Chair`(`ub_lum_invoice` CPT), email notification to `<robert@unitedbeats.org>`, and`@media print` official PDF invoice layout.
- **504 Outage Root-Cause Resolution (`infra/`)**:
  - Provisioned `/etc/php/8.4/fpm/pool.d/unitedbeats.conf` (`/run/php/php8.4-fpm-unitedbeats.sock`, `pm.max_children = 12`, `request_terminate_timeout = 30s`) and raised `[www]` pool `pm.max_children` from `8` to `16`.
  - Enabled `/etc/nginx/conf.d/unitedbeats-cache.conf` (`UNITEDBEATS` FastCGI cache, `X-UB-Cache: MISS -> HIT`, bypassing `POST` and `/wp-json/`).
- **CI/CD Alignment (`.github/workflows/deploy.yml` & `deploy.sh`)**:
  - Synced the complete live `wordpress-theme/unitedbeats/` (`v1.6.0` Lumbros Dark Rainbow Oil-Sheen + `v1.7.0` Lum $10K Commission) from Hetzner into git and updated `.github/workflows/deploy.yml` + `deploy.sh` to deploy the WordPress theme safely with `php -l` validation and FastCGI cache purge.

## Key Files

- `wordpress-theme/unitedbeats/lum-commission.php`: 5-question qualification dossier & $10,000.00 USD Private Commission Invoice template.
- `wordpress-theme/unitedbeats/functions.php`: Font/style enqueues, `ub_lum_invoice` CPT, `[ub_lum_commission]` shortcode, and `/wp-json/unitedbeats/v1/lum-invoice` REST route.
- `wordpress-theme/unitedbeats/style.css`: Lumbros Dark Rainbow Oil-Sheen, 12-Color Spectrum, 3.5s God-Light HUD, Sovereign Gold invoice styling, and `@media print` PDF stylesheet.
- `infra/`: Production PHP-FPM (`php-fpm-unitedbeats.conf`) and Nginx (`nginx-unitedbeats-cache.conf`, `nginx-site-unitedbeats.conf`) configurations.
- `.github/workflows/deploy.yml` & `deploy.sh`: Automated & manual WordPress theme deployment to Hetzner.
