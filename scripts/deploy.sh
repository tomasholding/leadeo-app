#!/bin/bash
# Mise à jour automatique : lancé toutes les 5 minutes par une tâche cron Hostinger.
# Ne fait rien s'il n'y a pas de nouvelle version sur GitHub.
set -euo pipefail
export PATH="/opt/alt/php83/usr/bin:/usr/local/bin:/usr/bin:/bin:$HOME/bin:$HOME/.local/bin:$PATH"
cd "$(dirname "$0")/.."

git fetch -q origin main
[ "$(git rev-parse HEAD)" = "$(git rev-parse origin/main)" ] && exit 0

# Une seule mise à jour à la fois.
LOCK=storage/framework/deploy.lock
mkdir "$LOCK" 2>/dev/null || exit 0
trap 'rmdir "$LOCK"' EXIT

echo "$(date '+%F %T') mise à jour vers $(git rev-parse --short origin/main)"
git merge -q --ff-only origin/main
composer install --no-dev --optimize-autoloader --no-interaction --quiet
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
echo "$(date '+%F %T') terminé"
