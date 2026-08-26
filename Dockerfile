# ============================================================
# Dockerfile de PRODUCCION para Inkbook (EasyPanel / Docker)
# Multi-stage: compila el frontend React/Vite y lo sirve con Apache + PHP 8.2
# ============================================================

# ---------- Stage 1: build del frontend ----------
FROM node:22-alpine AS frontend

WORKDIR /app/frontend

COPY frontend/package.json frontend/package-lock.json ./
RUN npm ci

COPY frontend/ ./
RUN npm run build

# ---------- Stage 2: PHP + Apache ----------
FROM php:8.2-apache

# Extensiones PHP requeridas por la app + unzip para Composer
# pdo_mysql: BD | curl: WhatsApp Evolution API | mbstring/xml: PHPMailer y Google API | zip: Composer
# NOTA: no se hace apt purge/autoremove porque romperia las librerias runtime (ej. libzip5) de las extensiones
RUN apt-get update && apt-get install -y --no-install-recommends \
        libzip-dev \
        libxml2-dev \
        libcurl4-openssl-dev \
        libonig-dev \
        unzip \
    && docker-php-ext-install pdo_mysql curl mbstring zip xml \
    && rm -rf /var/lib/apt/lists/*

# mod_rewrite para el .htaccess (routing SPA + HTTPS + bloqueo de archivos sensibles)
# ServerName: silencia el warning AH00558 de Apache en contenedores
RUN a2enmod rewrite \
    && sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf \
    && echo "ServerName localhost" >> /etc/apache2/apache2.conf

# Copiar el código de la app (respeta .dockerignore)
COPY . /var/www/html/

# Copiar el frontend compilado desde el stage anterior
COPY --from=frontend /app/frontend/dist /var/www/html/frontend/dist

# Composer desde imagen oficial y dependencias de produccion (sin require-dev)
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
RUN composer install --no-dev --optimize-autoloader --no-interaction

# Directorios escribibles en runtime (se montan como volúmenes en EasyPanel)
# mkdir -p: los crea aca porque .dockerignore los excluye del COPY
RUN mkdir -p /var/www/html/logs \
        /var/www/html/notificaciones/correos_guardados \
        /var/www/html/includes/google-credentials \
    && chown -R www-data:www-data \
        /var/www/html/logs \
        /var/www/html/notificaciones/correos_guardados \
        /var/www/html/includes/google-credentials

EXPOSE 80
