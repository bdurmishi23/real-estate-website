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
# ones. This cleanup at build time isn't enough on its own - something in
# Railway's runtime re-enables a conflicting MPM between build and
# container start, so the same fix has to run again in CMD below right
# before Apache actually starts (confirmed against Railway's own reports
# of this exact error on php:apache images).
RUN rm -f /etc/apache2/mods-enabled/mpm_*.load /etc/apache2/mods-enabled/mpm_*.conf \
    && a2enmod mpm_prefork rewrite \
    && sed -ri -e 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf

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

# Re-apply the MPM fix here (not just at build time - see above), and
# patch Apache's listen port from Railway's $PORT, which is only
# available at runtime.
CMD ["bash", "-c", "set -e; a2dismod mpm_event mpm_worker 2>/dev/null || true; rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.* 2>/dev/null || true; a2enmod mpm_prefork > /dev/null; sed -i \"s/80/${PORT:-80}/g\" /etc/apache2/ports.conf /etc/apache2/sites-available/000-default.conf; apache2ctl -t; exec apache2-foreground"]
