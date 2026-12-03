# Image de développement du back Symfony (PHP 8.3 + Composer + extensions du projet)
FROM php:8.3-cli

# Installeur d'extensions PHP (gère les dépendances système)
COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions intl pdo_mysql zip opcache

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

# Réglages de dev : erreurs visibles, mémoire suffisante pour Composer et PHPUnit.
# OPcache actif aussi en CLI (le serveur `php -S` est en CLI) ; revalidate_freq=0 : les modifications
# de code sont prises en compte immédiatement.
RUN { \
      echo 'memory_limit=512M'; \
      echo 'display_errors=On'; \
      echo 'date.timezone=Europe/Paris'; \
      echo 'opcache.enable_cli=1'; \
      echo 'opcache.memory_consumption=256'; \
      echo 'opcache.max_accelerated_files=20000'; \
      echo 'opcache.revalidate_freq=0'; \
      echo 'realpath_cache_size=4096K'; \
      echo 'realpath_cache_ttl=600'; \
    } > /usr/local/etc/php/conf.d/dev.ini

WORKDIR /app
