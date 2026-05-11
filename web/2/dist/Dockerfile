FROM php:8.2-fpm

ENV PUPPETEER_SKIP_CHROMIUM_DOWNLOAD=true \
    PUPPETEER_EXECUTABLE_PATH=/usr/bin/chromium \
    APP_URL=http://localhost:5000/ \
    BOT_URL=http://localhost:3001 \
    FLAG=FLAG{fakeflag} \
    ADMIN_USERNAME=admin \
    ADMIN_PASSWORD=redacted \
    ADMIN_UPLOAD_FILENAME=admin-private.pdf

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        ca-certificates \
        chromium \
        fonts-liberation \
        nodejs \
        npm \
        curl \
        nginx \
        supervisor \
    && rm -rf /var/lib/apt/lists/*

RUN sed -i 's/^user = www-data/user = appuser/' /usr/local/etc/php-fpm.d/www.conf \
    && sed -i 's/^group = www-data/group = appuser/' /usr/local/etc/php-fpm.d/www.conf

RUN rm -f /etc/nginx/sites-enabled/default
COPY conf/nginx.conf /etc/nginx/conf.d/default.conf

WORKDIR /opt/webapp
COPY webapp/ /opt/webapp/

COPY bot/package*.json /opt/bot/
WORKDIR /opt/bot
RUN npm install --omit=dev
COPY bot/ /opt/bot/

COPY conf/supervisord.conf /etc/supervisor/conf.d/supervisord.conf
COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh

RUN adduser --disabled-password --gecos "" appuser \
    && chmod +x /usr/local/bin/docker-entrypoint.sh \
    && mkdir -p /opt/webapp/instance/uploads \
    && chown -R appuser:appuser /opt/webapp/instance \
    && chown -R appuser:appuser /opt/bot

EXPOSE 5000

ENTRYPOINT ["docker-entrypoint.sh"]
