#!/usr/bin/env bash
# Deploy satu versi ke server. Dijalankan lewat SSH oleh .github/workflows/deploy.yml,
# atau manual di server:
#
#   bash scripts/deploy.sh /var/www/printshop v1.2.0
#
# Argumen kedua boleh tag versi, nama branch, atau hash commit.
set -euo pipefail

app_dir="${1:?Folder aplikasi wajib diisi}"
ref="${2:?Tag, branch, atau commit wajib diisi}"

cd "$app_dir"

git fetch --tags --force --prune origin
commit=$(git rev-parse --verify --quiet "origin/${ref}^{commit}" || git rev-parse --verify "${ref}^{commit}")
previous=$(git rev-parse --short HEAD)
echo "Deploy ${ref} (${commit}), versi sebelumnya ${previous}"

php artisan down --retry=30 || true
trap 'php artisan up' EXIT

# Backup memakai kode dan database yang masih lama, sebelum ada migrasi baru.
if php artisan list --raw | grep -q '^app:backup'; then
    php artisan app:backup
else
    echo "Peringatan: app:backup belum ada di versi ${previous}, backup sebelum deploy dilewati."
fi

git checkout --force --detach "$commit"

composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader
npm ci
npm run build

php artisan migrate --force
php artisan storage:link 2>/dev/null || true
php artisan optimize:clear
php artisan optimize
php artisan queue:restart

echo "$(date '+%Y-%m-%d %H:%M:%S') ${ref} ${commit} (sebelumnya ${previous})" >> storage/logs/deploy.log
echo "Deploy ${ref} selesai."
