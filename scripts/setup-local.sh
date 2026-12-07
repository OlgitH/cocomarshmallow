#!/usr/bin/env bash
# One-shot local setup: install WP, activate theme + plugins, seed starter content.
# Usage: scripts/setup-local.sh [admin_user] [admin_email] [admin_password]
set -euo pipefail
cd "$(dirname "$0")/.."

ADMIN_USER="${1:-admin}"
ADMIN_EMAIL="${2:-hello@cocomarshmallowbooks.co.uk}"
ADMIN_PASSWORD="${3:-$(openssl rand -base64 18 | tr -d '/+=' | cut -c1-20)}"
if docker compose version >/dev/null 2>&1; then DC="docker compose"; else DC="docker-compose"; fi
WP="$DC exec -T -u www-data wordpress wp"

if [ ! -f web/wp-load.php ]; then
  $WP core download
fi

if ! $WP core is-installed 2>/dev/null; then
  $WP core install --url="$(grep -E '^WP_HOME=' .env | cut -d= -f2- | tr -d "'\"")" --title="Cocomarshmallow Books" \
    --admin_user="$ADMIN_USER" --admin_email="$ADMIN_EMAIL" --admin_password="$ADMIN_PASSWORD" --skip-email
  echo "Admin login: $ADMIN_USER / $ADMIN_PASSWORD  (shown once, save it)"
fi

for plugin in woocommerce woocommerce-gateway-stripe seo-by-rank-math; do
  $WP plugin is-installed "$plugin" || $WP plugin install "$plugin"
  $WP plugin activate "$plugin"
done
ACF_KEY="$(grep -E '^ACF_PRO_LICENSE=' .env | cut -d= -f2- | tr -d "'\"" || true)"
if ! $WP plugin is-installed advanced-custom-fields-pro && [ -n "$ACF_KEY" ]; then
  $WP plugin install "https://connect.advancedcustomfields.com/v2/plugins/download?p=pro&k=$ACF_KEY"
fi
$WP plugin is-installed advanced-custom-fields-pro && $WP plugin activate advanced-custom-fields-pro || echo "ACF Pro not installed (set ACF_PRO_LICENSE in .env, then run this again)."
$WP theme activate cocomarshmallow
$WP option update blog_public 0   # keep local copies out of search engines
$WP eval-file scripts/seed.php
