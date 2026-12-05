# t2s-front in one container: Apache with mod_php (official php image), serving the pages of
# html/app/ under the URL prefixes named in T2S_APACHE_PREFIXES. The code is not copied into
# the image: the repository is mounted read-only at /app/t2s-front (docker-compose.yml), so a
# git pull is live at once, as with PHP-FPM.
FROM php:8.3-apache

# mysqli (database), intl (Normalizer, number and date formatting); curl, mbstring and json are
# part of the official build. php.ini-production: no error text sent to visitors.
RUN apt-get update \
 && apt-get install -y --no-install-recommends libicu-dev \
 && docker-php-ext-install mysqli intl \
 && apt-get purge -y --auto-remove libicu-dev \
 && apt-get install -y --no-install-recommends libicu72 \
 && rm -rf /var/lib/apt/lists/* \
 && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
 && a2enmod remoteip headers

# The prefixes Apache maps to html/app/, as a regular expression alternation. Keep it in step
# with T2S_URL_PREFIXES of .env, which decides language and mode for each prefix.
ENV T2S_APACHE_PREFIXES="en|fr"

COPY t2s-front.conf /etc/apache2/sites-available/000-default.conf
