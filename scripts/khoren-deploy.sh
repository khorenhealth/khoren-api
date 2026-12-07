#!/bin/bash
set -euo pipefail
export HOME=/root
export COMPOSER_HOME=/root/.composer
export COMPOSER_ALLOW_SUPERUSER=1
APP_DIR=/var/www/khoren-api
BUCKET=khoren-api-deploy-292759875127
KEY=releases/khoren-api-latest.tar.gz
STAGE=/tmp/khoren-release
STAMP=$(date -u +%Y%m%d%H%M%S)

aws s3 cp "s3://${BUCKET}/${KEY}" /tmp/khoren-api-latest.tar.gz
rm -rf "$STAGE"
mkdir -p "$STAGE"
tar -xzf /tmp/khoren-api-latest.tar.gz -C "$STAGE"

if [ -f "$APP_DIR/.env" ]; then
  cp "$APP_DIR/.env" /tmp/khoren.env.bak
fi

mkdir -p "$APP_DIR"
rsync -a --delete \
  --exclude='.env' \
  --exclude='storage/app' \
  --exclude='storage/logs/*' \
  --exclude='storage/framework/cache/*' \
  --exclude='storage/framework/sessions/*' \
  --exclude='storage/framework/views/*' \
  --exclude='bootstrap/cache/*.php' \
  "$STAGE/" "$APP_DIR/" || true

if [ -f /tmp/khoren.env.bak ]; then
  cp /tmp/khoren.env.bak "$APP_DIR/.env"
fi

# Leave DB_PASSWORD as stored in .env. The database password is self-managed.
php <<'PHP'
$envPath = '/var/www/khoren-api/.env';
$lines = file($envPath, FILE_IGNORE_NEW_LINES);
$updates = [
    'DB_SSLMODE' => 'require',
    'SESSION_DRIVER' => 'file',
    'CACHE_STORE' => 'database',
    'QUEUE_CONNECTION' => 'database',
    'MAIL_MAILER' => 'ses',
    'MAIL_FROM_ADDRESS' => 'admin@trykhoren.com',
    'AWS_DEFAULT_REGION' => 'eu-north-1',
];
$format = function (string $key, string $value): string {
    $escaped = str_replace(['\\', "'"], ['\\\\', "\\'"], $value);

    return $key."='".$escaped."'";
};
$seen = [];
foreach ($lines as $i => $line) {
    foreach ($updates as $key => $value) {
        if (str_starts_with($line, $key . '=')) {
            $lines[$i] = $format($key, $value);
            $seen[$key] = true;
        }
    }
}
foreach ($updates as $key => $value) {
    if (! isset($seen[$key])) {
        $lines[] = $format($key, $value);
    }
}
if (file_put_contents($envPath, implode("\n", $lines)."\n") === false) {
    fwrite(STDERR, "Failed to write .env\n");
    exit(1);
}
PHP

mkdir -p "$APP_DIR/storage/framework/"{cache,sessions,views} "$APP_DIR/storage/logs" "$APP_DIR/bootstrap/cache"
cd "$APP_DIR"
composer install --no-dev --optimize-autoloader --no-interaction
php artisan config:clear
php artisan migrate --force
php artisan route:clear
php artisan view:clear
php artisan config:cache
php artisan storage:link
php artisan view:cache || true
chown -R apache:apache "$APP_DIR"
systemctl reload php-fpm || systemctl reload php8.3-fpm || systemctl reload php8.4-fpm || systemctl reload php8.5-fpm || true
systemctl reload nginx || true
install -m 755 "$APP_DIR/scripts/khoren-deploy.sh" /usr/local/bin/khoren-deploy.sh
echo "DEPLOY_OK $STAMP"
