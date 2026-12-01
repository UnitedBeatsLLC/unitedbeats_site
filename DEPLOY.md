# Deployment Guide

UnitedBeats is deployed to a Hetzner host (`root@robertpelloni.com`) running Nginx and serving `index.html` and `ads.txt` across `unitedbeats.org`, `unitedbeats.net`, and `unitedbeats.site`.

## Domain serving matrix (2026-12-01)

| Domain | Vhost | Content | Forwards? |
|---|---|---|---|
| `unitedbeats.org` | `sites-available/unitedbeats` (Cloudflare-fronted) | WP `unitedbeats_wp` (primary site) | — |
| `unitedbeats.net` | `sites-available/unitedbeats.net` (split 2026-12-01) | own static placeholder page (`net/index.html` → `/var/www/unitedbeats.net/`) | **No** — standalone vhost |
| `unitedbeats.site` | `sites-available/unitedbeats.site` (split 2026-11-26) | WP `unitedbeats_site_wp` + static content root (Pressure Circle) | **No** — cross-domain forwards blocked |

**No-domain-forwards rule (owner directive):** a United Beats domain serves its own site and never 301s to another one. Enforced by `wp-content/mu-plugins/ub-no-crossdomain-redirect.php` (source: `infra/ub-no-crossdomain-redirect.php`) in both WP installs — same-domain redirects (www↔apex, slug canonicalization) are preserved. Revert: delete that one file.

**`.net` split (2026-12-01):** `unitedbeats.net` left the shared vhost for its own static site (`infra/nginx-site-unitedbeats-net.conf`, source page `net/index.html`); the shared vhost backup is `/etc/nginx/sites-available/unitedbeats.bak-2026-12-01-net-split`. TLS: reuses the `unitedbeats.org` multi-domain cert (covers `.net` + www, valid to 2027-02-26) — when that renews it keeps covering `.net` only while `.net` stays on it; a dedicated cert (`certbot --nginx -d unitedbeats.net -d www.unitedbeats.net`) is the alternative if the domains ever diverge.

## Automated CI/CD (GitHub Actions)

The repository includes `.github/workflows/deploy.yml` which automatically deploys on every push to `main` or via manual `workflow_dispatch`.

### Required Repository Secrets

In your GitHub repository settings under **Settings > Secrets and variables > Actions**, configure:

* `HETZNER_HOST`: Direct IP or unproxied hostname of your Hetzner server.
* `HETZNER_SSH_KEY`: Private SSH key (ED25519 or RSA) authorized in `/root/.ssh/authorized_keys`.
* `HETZNER_USER`: (Optional, defaults to `root`).
* `HETZNER_PORT`: (Optional, defaults to `22`).

## Manual Deployment (`deploy.sh`)

From an environment with authorized SSH keys:

```bash
chmod +x deploy.sh
./deploy.sh
```

This script uploads `index.html`, ensures permissions (`www-data:www-data`), configures Nginx virtual host with SSL, and reloads Nginx.
