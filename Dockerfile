FROM php:8.2-apache

# unzip is required by Composer to extract downloaded packages - without
# it (and no zip PHP extension either), composer install fails outright
RUN apt-get update \
    && apt-get install -y --no-install-recommends unzip git \
    && rm -rf /var/lib/apt/lists/*

# mysqli + fileinfo are required by composer.json (fileinfo ships with PHP
# core but isn't always enabled by default in this base image)
RUN docker-php-ext-install mysqli fileinfo

# The app relies on .htaccess for RewriteRule-based routing and for
# blocking direct access to src/, tests/, database/, vendor/, .env - both
# need Apache modules/config this base image doesn't turn on by default.
#
# mod_php only works with the prefork MPM, not the threaded worker/event
# ones - installing unzip/git above can retrigger apache2's package
# postinst hooks and re-enable Debian's default (event) alongside the
# already-enabled prefork, which Apache refuses to start with ("More
# than one MPM loaded"). a2dismod can silently no-op depending on prior
# state, so remove the conflicting mods-enabled symlinks directly instead
# of relying on its exit code.
RUN rm -f /etc/apache2/mods-enabled/mpm_*.load /etc/apache2/mods-enabled/mpm_*.conf \
    && a2enmod mpm_prefork rewrite \
    && sed -ri -e 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf \
    && echo "=== mods-enabled after fix ===" \
    && ls -la /etc/apache2/mods-enabled/ | grep -i mpm

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Copy only the composer manifests first so this layer is cached unless
# dependencies actually change
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --optimize-autoloader

COPY . .

RUN mkdir -p uploads/properties uploads/profile_pics \
    && chown -R www-data:www-data uploads

EXPOSE 80

# Railway assigns a dynamic $PORT at runtime (not at build time), so the
# listen port has to be patched into Apache's config at container startup
CMD sh -c "sed -i \"s/80/\${PORT:-80}/g\" /etc/apache2/ports.conf /etc/apache2/sites-available/000-default.conf && apache2-foreground"
