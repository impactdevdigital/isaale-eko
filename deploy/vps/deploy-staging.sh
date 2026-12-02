#!/usr/bin/env bash
# Build and (re)start the staging copy at staging.isaleeeko.com.
# Usage (as deploy, on the server):
#   ~/isaale-eko-staging/deploy/vps/deploy-staging.sh [branch]
#   ~/isaale-eko-staging/deploy/vps/deploy-staging.sh [branch] --copy-catalogue
#
# --copy-catalogue replaces staging's products, categories, banners, recipes,
# stories, hours and settings with the live ones. No customers, orders or
# messages are copied.
set -euo pipefail

BRANCH="${1:-main}"
VPS_DIR="$(cd "$(dirname "$0")" && pwd)"
REPO_DIR="$(cd "$VPS_DIR/../.." && pwd)"
LIVE_DIR="${LIVE_DIR:-$HOME/isaale-eko/deploy/vps}"
cd "$REPO_DIR"

echo "==> Updating staging code to origin/$BRANCH"
git fetch --quiet origin "$BRANCH"
git checkout --quiet -B "$BRANCH" "origin/$BRANCH"
cd "$VPS_DIR"

# First run: write the staging settings (Asha on, no payments, emails only logged).
if [ ! -f .env.staging ]; then
  echo "==> Creating .env.staging"
  umask 077
  DB_PASSWORD="$(openssl rand -hex 16)"
  cat > .env.staging <<EOF
APP_NAME="Ìsàlèè Èkó (staging)"
APP_ENV=staging
APP_DEBUG=false
APP_KEY=base64:$(openssl rand -base64 32)
APP_URL=https://staging.isaleeeko.com
APP_LOCALE=en
LOG_LEVEL=info
STAGING_DB_PASSWORD=$DB_PASSWORD
DB_DATABASE=isaale_eko_staging
DB_USERNAME=staging
DB_PASSWORD=$DB_PASSWORD
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=sync
SHOP_CURRENCY=CAD
SHOP_TIMEZONE=America/Moncton
SQUARE_ENV=sandbox
SQUARE_SYNC_ORDERS=false
LOYALTY_ENABLED=false
MAIL_MAILER=log
MAIL_FROM_ADDRESS=hello@isaleeeko.com
MAIL_FROM_NAME="Ìsàlèè Èkó staging"
ASHA_ENABLED=true
ASHA_DAILY_LIMIT=200
GEMINI_API_KEY=
ANTHROPIC_API_KEY=
EOF
fi

compose() { docker compose --env-file .env.staging -f compose.staging.yml "$@"; }

echo "==> Building and starting"
compose build web
compose up -d --remove-orphans

echo "==> Waiting for staging"
for i in $(seq 1 60); do
  if [ "$(docker inspect -f '{{.State.Health.Status}}' "$(compose ps -q web)" 2>/dev/null)" = "healthy" ]; then
    break
  fi
  sleep 3
done

if [ "${2:-}" = "--copy-catalogue" ]; then
  echo "==> Copying the live catalogue (no customer data)"
  TABLES="categories countries products product_variations collections collection_product ingredients ingredient_products ingredient_substitutions recipes recipe_ingredients product_recipe meal_combos meal_combo_recipes banners stories product_story recipe_story store_hours store_closures settings translations"
  LIST="$(echo "$TABLES" | tr ' ' ',')"
  ARGS=""
  for t in $TABLES; do ARGS="$ARGS -t public.$t"; done
  {
    echo "SET session_replication_role = replica;"
    echo "TRUNCATE $LIST CASCADE;"
    (cd "$LIVE_DIR" && docker compose exec -T db sh -c "pg_dump -U \"\$POSTGRES_USER\" -d \"\$POSTGRES_DB\" --data-only $ARGS")
    echo "UPDATE public.recipes SET approved_by = NULL;"
  } | compose exec -T stagingdb psql -q -v ON_ERROR_STOP=1 --single-transaction -U staging -d isaale_eko_staging > /dev/null
  # Uploaded product and banner pictures.
  (cd "$LIVE_DIR" && docker compose exec -T app tar -C /var/www/html/storage/app -cf - public) | compose exec -T web tar -C /var/www/html/storage/app -xf -
  compose exec -T web php artisan cache:clear
fi

compose ps
echo "==> Staging is on $(git -C "$REPO_DIR" log --oneline -1)"
