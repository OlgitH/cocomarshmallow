#!/usr/bin/env bash
# One-off move of an existing install from the Bedrock layout to standard WordPress.
# Run from the project root. With a git ref it also checks that ref out (use on the server):
#   git fetch && git show origin/BRANCH:scripts/migrate-from-bedrock.sh > ~/migrate.sh && bash ~/migrate.sh origin/BRANCH
set -euo pipefail
REF="${1:-}"
if docker compose version >/dev/null 2>&1; then DC="docker compose"; else DC="docker-compose"; fi
[ -d web/app/plugins ] && [ -f web/wp/wp-includes/version.php ] || { echo "Not a Bedrock install, nothing to do."; exit 1; }
VERSION="$(sed -n "s/^\$wp_version = '\(.*\)';/\1/p" web/wp/wp-includes/version.php)"
SITE="$(sed -n "s/^WP_HOME=['\"]\{0,1\}\([^'\"]*\).*/\1/p" .env)"
BACKUP="$HOME/backups/bedrock-$(date +%Y%m%d%H%M%S)"

echo "== Backup to $BACKUP (WordPress $VERSION, $SITE)"
mkdir -p "$BACKUP" && chmod 700 "$BACKUP"
$DC exec -T db sh -c 'exec mysqldump --no-tablespaces --single-transaction -uroot -p"$MYSQL_ROOT_PASSWORD" "$MYSQL_DATABASE"' </dev/null | gzip > "$BACKUP/db.sql.gz"
tar czf "$BACKUP/files.tgz" --exclude=./.git .
git rev-parse HEAD > "$BACKUP/commit"

echo "== Site down"
$DC stop caddy wordpress
[ -z "$REF" ] || git reset --hard "$REF"

# Keep the ACF Pro licence (previously in Composer's auth.json) so wp-admin can update it.
if ! grep -q '^ACF_PRO_LICENSE=' .env && [ -f auth.json ]; then
  KEY="$(sed -n 's/.*"username": *"\([^"]*\)".*/\1/p' auth.json)"
  printf "\nACF_PRO_LICENSE='%s'\n" "$KEY" >> .env
fi

echo "== Move plugins, themes and uploads"
$DC build wordpress
ROOT="$DC run --rm --no-deps -T -u root -v $PWD:/project wordpress"
$ROOT bash -euc '
  cd /project/web
  mkdir -p wp-content/plugins wp-content/themes wp-content/uploads wp-content/upgrade
  shopt -s nullglob
  mv app/plugins/*/ wp-content/plugins/
  [ ! -d app/themes/twentytwentyfive ] || mv app/themes/twentytwentyfive wp-content/themes/
  cp -a app/uploads/. wp-content/uploads/
  rm -rf app wp ../vendor
  chown -R www-data:www-data .
' </dev/null

echo "== Install WordPress $VERSION core"
$DC run --rm -T -u www-data wordpress wp core download --version="$VERSION" --skip-content </dev/null

echo "== Rewrite stored addresses"
$DC up -d
WP="$DC exec -T -u www-data wordpress wp"
replace() { $WP search-replace "$1" "$2" --all-tables-with-prefix --skip-columns=guid --report-changed-only </dev/null; }
for dir in uploads plugins themes; do
  replace "/app/$dir/" "/wp-content/$dir/"
  replace "\\/app\\/$dir\\/" "\\/wp-content\\/$dir\\/"
done
replace "/web/wp/" "/web/"
replace "$SITE/wp/" "$SITE/"
$WP option update siteurl "$SITE" </dev/null
$WP rewrite flush </dev/null
$WP transient delete --all </dev/null
$WP cache flush </dev/null
echo "== Done. Backup: $BACKUP"
