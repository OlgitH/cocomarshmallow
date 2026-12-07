# Cocomarshmallow Books

Standard WordPress on Docker (WooCommerce, ACF Pro, Rank Math, Stripe) with the custom theme in `web/wp-content/themes/cocomarshmallow`.

Only the theme, `wp-config.php` and one must-use plugin are in git. WordPress core, plugins and uploads live on the server and are updated from wp-admin, so **back them up on the server**; git does not have them.

## Local
```
docker-compose up -d --build        # or: docker compose up -d --build
scripts/setup-local.sh              # installs WP, activates plugins/theme, seeds placeholder content
```
Site: http://localhost:8088 (admin: /wp-admin). The port is set in `docker-compose.override.yml`; keep `WP_HOME` in `.env` in sync.

## ACF Pro
Set `ACF_PRO_LICENSE` in `.env`; updates then appear in wp-admin like any other plugin.
Fields are registered in code (`inc/acf-fields.php`). Until ACF Pro is installed, simple meta boxes stand in for them.

## Stripe / email
Set the `STRIPE_*` and `SMTP_*` values in `.env` (see `.env.example`). They override the plugin settings via `web/wp-content/mu-plugins/cm-integrations.php`.

After editing `.env`, run `docker compose up -d` so PHP picks up the new values.

## Content
- **Books**: WooCommerce products. Tick "Feature in homepage hero" for the hero book (else the newest is used); mark products "featured" for the homepage grid.
- **Children's activities**: Activities > Add new, upload the file, it appears on the activities page with a download button.
- **Social links / contact email**: Site settings (ACF options page).
