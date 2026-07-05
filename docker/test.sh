#!/bin/sh
# Run PHPUnit with an isolated test environment inside the dev container.
# Docker Compose injects MySQL/file-session vars that break feature tests.
export APP_ENV=testing
export APP_KEY=base64:3ilviXqB9u6DX1NRcyWGJ+sjySF+H18CPDGb3+IVwMQ=
export DB_CONNECTION=sqlite
export DB_DATABASE=:memory:
export SESSION_DRIVER=array
export CACHE_DRIVER=array
export QUEUE_CONNECTION=sync
export MAIL_MAILER=array
exec php artisan test "$@"
