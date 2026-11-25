# Image de développement du back Symfony (PHP 8.3 + Composer + extensions du projet)
FROM php:8.3-cli

# Installeur d'extensions PHP (gère les dépendances système)
COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions intl pdo_mysql zip opcache

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

# Réglages de dev : erreurs visibles, mémoire suffisante pour Composer et PHPUnit
RUN { \
      echo 'memory_limit=512M'; \
      echo 'display_errors=On'; \
      echo 'date.timezone=Europe/Paris'; \
    } > /usr/local/etc/php/conf.d/dev.ini

WORKDIR /app
