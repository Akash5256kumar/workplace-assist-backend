#!/usr/bin/env bash
# Deploys this backend to the pilot server. SERVER (user@host) comes from the
# DEPLOY_SERVER secret in CI, or the environment when run by hand.
# Server-only files (.env, Firebase key, audio) are never overwritten.
set -euo pipefail
SERVER=${SERVER:?set SERVER=user@host}
APP_DIR=${APP_DIR:-/var/www/workplace-assist-backend}
HEALTH_URL=${HEALTH_URL:-https://workplace.welovegoogle.ai/up}
cd "$(dirname "$0")/.."

rsync -az --delete \
  --exclude='.git/' --exclude='vendor/' --exclude='node_modules/' --exclude='.env' \
  --exclude='.claude/' --exclude='.cursor/' --exclude='.mcp.json' --exclude='deploy/' \
  --exclude='storage/logs/' --exclude='storage/app/private/' --exclude='storage/app/*.mp3' \
  --exclude='storage/framework/cache/data/' --exclude='storage/framework/sessions/' \
  --exclude='storage/framework/views/' --exclude='bootstrap/cache/*.php' \
  ./ "$SERVER:$APP_DIR/"

# Worker units live in deploy/ (excluded above); install them so changes ship with the code.
scp -q deploy/workplace-queue.service deploy/workplace-push.service "$SERVER:/etc/systemd/system/"

ssh "$SERVER" "set -e; cd $APP_DIR
  systemctl daemon-reload
  systemctl enable --quiet workplace-push
  COMPOSER_ALLOW_SUPERUSER=1 php8.4 \$(command -v composer) install --no-dev --optimize-autoloader --no-interaction --no-progress
  chown -R www-data:www-data storage bootstrap/cache
  sudo -u www-data php8.4 artisan migrate --force --no-interaction
  sudo -u www-data php8.4 artisan optimize --no-interaction
  systemctl restart workplace-queue workplace-push workplace-reverb php8.4-fpm
  curl -fsS -o /dev/null -w 'health: %{http_code}\n' $HEALTH_URL"
