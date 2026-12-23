FROM ghcr.io/wyrihaximusnet/php:8.5-nts-alpine-slim-dev-root AS dependencies

WORKDIR /workdir

COPY composer.json composer.lock next.php /workdir/
COPY src/ /workdir/src/

RUN composer install --ansi --no-progress --no-interaction --prefer-dist --no-scripts --no-dev -o

FROM ghcr.io/wyrihaximusnet/php:8.5-nts-alpine-slim-root AS runtime

COPY --from=dependencies /workdir/next.php /workdir/next.php
COPY --from=dependencies /workdir/src/ /workdir/src/
COPY --from=dependencies /workdir/vendor/ /workdir/vendor/

ENTRYPOINT ["php", "/workdir/next.php"]
