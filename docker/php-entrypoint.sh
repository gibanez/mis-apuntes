#!/bin/sh
set -eu

cd /var/www/html

# El image stock no trae pdo_mysql, zip, mbstring ni curl. Se instalan una vez
# por contenedor (el resultado vive en el filesystem del container, no en el
# bind mount), por eso el chequeo es con php -m y no con un archivo marcador.
if ! php -m | grep -qi '^pdo_mysql$'; then
    apk add --no-cache \
        git unzip curl curl-dev \
        libzip-dev libsodium-dev oniguruma-dev \
        tesseract-ocr poppler-utils util-linux

    # El paquete de datos en español no está en todos los repos de Alpine.
    apk add --no-cache tesseract-ocr-data-spa || \
        echo "WARN: tesseract-ocr-data-spa no disponible; OCR puede pedir TESSERACT_LANG=eng" >&2

    for ext in pdo_mysql mbstring zip curl sodium; do
        php -m | grep -qi "^$ext$" || docker-php-ext-install -j"$(nproc)" "$ext"
    done
fi

if ! command -v composer >/dev/null 2>&1; then
    curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer
fi

mkdir -p storage/media/subjects storage/logs public/media/subjects

# El worker comparte el bind mount con php: no debe correr composer en paralelo.
if [ "${SKIP_COMPOSER:-0}" != "1" ] && [ ! -f vendor/autoload.php ]; then
    COMPOSER_ALLOW_SUPERUSER=1 flock storage/composer_install.lock -c \
        'cd /var/www/html && COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader'
fi

# php-fpm corre los workers como www-data (uid 82 en Alpine).
chown -R www-data:www-data storage public/media 2>/dev/null || true

exec "$@"
