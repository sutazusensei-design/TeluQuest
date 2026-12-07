# TeluQuest — image untuk Railway (atau server Docker lain).
# Isi: PHP 8.3 (FrankenPHP) + aset Vite + Blender (konversi FBX -> GLB, render potret CPU/Cycles).
# Data (SQLite + file unggahan) disimpan di Volume yang di-mount ke /app/storage.

# ---------- 1. Dependensi PHP ----------
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
# Termasuk paket dev: halaman dokumentasi API (/docs) memakai Scribe
RUN composer install --no-interaction --no-scripts --no-autoloader --prefer-dist --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --optimize --no-scripts

# ---------- 2. Aset frontend (Tailwind/Vite) ----------
FROM node:22-bookworm-slim AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY --from=vendor /app /app
RUN npm run build

# ---------- 3. Runtime ----------
FROM dunglas/frankenphp:1-php8.3-bookworm

ARG BLENDER_VERSION=5.2.2
ARG BLENDER_SERIES=5.2

# Library sistem yang dibutuhkan Blender saat berjalan tanpa layar (--background)
RUN apt-get update && apt-get install -y --no-install-recommends \
        ca-certificates curl xz-utils sqlite3 \
        libx11-6 libxi6 libxxf86vm1 libxfixes3 libxrender1 libxext6 libxkbcommon0 \
        libsm6 libice6 libgl1 libegl1 libglib2.0-0 libgomp1 \
    && rm -rf /var/lib/apt/lists/*

RUN curl -fsSL "https://download.blender.org/release/Blender${BLENDER_SERIES}/blender-${BLENDER_VERSION}-linux-x64.tar.xz" \
        | tar -xJ -C /opt \
    && ln -s "/opt/blender-${BLENDER_VERSION}-linux-x64/blender" /usr/local/bin/blender

RUN install-php-extensions pdo_sqlite pdo_mysql zip gd intl bcmath pcntl opcache exif

COPY docker/php.ini $PHP_INI_DIR/conf.d/zz-teluquest.ini

WORKDIR /app
COPY --from=assets /app /app
RUN rm -rf node_modules \
    && chmod +x docker/start.sh \
    && mkdir -p /app/storage-template \
    && cp -r /app/storage/. /app/storage-template/

ENV APP_ENV=production \
    APP_DEBUG=false \
    BLENDER_PATH=/usr/local/bin/blender \
    GEOAR_RENDER_ENGINE=CYCLES \
    DB_CONNECTION=sqlite \
    DB_DATABASE=/app/storage/database.sqlite \
    QUEUE_CONNECTION=database \
    LOG_CHANNEL=stderr

EXPOSE 8080
CMD ["/app/docker/start.sh"]
