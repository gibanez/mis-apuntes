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
        tesseract-ocr poppler-utils util-linux \
        ffmpeg

    # El paquete de datos en español no está en todos los repos de Alpine.
    apk add --no-cache tesseract-ocr-data-spa || \
        echo "WARN: tesseract-ocr-data-spa no disponible; OCR puede pedir TESSERACT_LANG=eng" >&2

    # whisper.cpp (binario whisper-cli) sólo está en repos recientes. Sin él la
    # app sigue funcionando: los audios se suben y la transcripción queda como
    # tarea fallida con un mensaje claro hasta instalar el binario.
    apk add --no-cache whisper.cpp || \
        echo "WARN: whisper.cpp no disponible en el repo de esta imagen; instalá whisper-cli y apuntá WHISPER_CLI_PATH" >&2

    for ext in pdo_mysql mbstring zip curl sodium; do
        php -m | grep -qi "^$ext$" || docker-php-ext-install -j"$(nproc)" "$ext"
    done
fi

if ! command -v composer >/dev/null 2>&1; then
    curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer
fi

mkdir -p storage/media/subjects storage/logs storage/models storage/tmp public/media/subjects

# El modelo de Whisper vive en storage/models (persistente por el bind mount, no
# se versiona). Se descarga una sola vez; las transcripciones usan el archivo.
MODEL_PATH="${WHISPER_MODEL_PATH:-storage/models/ggml-base.bin}"
case "$MODEL_PATH" in
    /*) MODEL_FILE="$MODEL_PATH" ;;
    *) MODEL_FILE="/var/www/html/$MODEL_PATH" ;;
esac
if [ ! -f "$MODEL_FILE" ] && [ "${WHISPER_MODEL_DOWNLOAD:-1}" != "0" ]; then
    MODEL_URL="${WHISPER_MODEL_URL:-https://huggingface.co/ggerganov/whisper.cpp/resolve/main/ggml-base.bin}"
    mkdir -p "$(dirname "$MODEL_FILE")"
    # php y worker comparten el bind mount: el lock serializa las descargas y el
    # segundo proceso, al entrar, vuelve a chequear si el archivo ya existe.
    if flock storage/models.lock sh -c "
        if [ -f '$MODEL_FILE' ]; then
            echo 'Modelo de Whisper ya presente.'
            exit 0
        fi
        echo 'Descargando el modelo de Whisper en $MODEL_FILE ...'
        curl -fsSL --retry 3 -o '$MODEL_FILE.part' '$MODEL_URL' \
            && mv '$MODEL_FILE.part' '$MODEL_FILE'
    "; then
        echo "Modelo de Whisper listo."
    else
        rm -f "$MODEL_FILE.part"
        echo "WARN: no se pudo descargar el modelo de Whisper; la transcripción quedará fallida" >&2
    fi
fi

# El worker comparte el bind mount con php: no debe correr composer en paralelo.
if [ "${SKIP_COMPOSER:-0}" != "1" ] && [ ! -f vendor/autoload.php ]; then
    COMPOSER_ALLOW_SUPERUSER=1 flock storage/composer_install.lock -c \
        'cd /var/www/html && COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader'
fi

# php-fpm corre los workers como www-data (uid 82 en Alpine).
chown -R www-data:www-data storage public/media 2>/dev/null || true

exec "$@"
