#!/usr/bin/env bash
# Writes web/.env for the Docker stack that the end-to-end tests run against in GitHub Actions.
# Throwaway values only: the stack lives for one CI job. (Locally the stack uses your own web/.env.)
set -euo pipefail

cd "$(dirname "$0")/../../web"
cp .env.example .env

set_env() { # set_env NAME VALUE — replace the line if present, append otherwise
	if grep -q "^$1=" .env; then sed -i "s|^$1=.*|$1=$2|" .env; else echo "$1=$2" >> .env; fi
}

set_env APP_KEY "base64:$(head -c 32 /dev/urandom | base64)"
set_env APP_URL https://local.fotobook.com
set_env MAIL_MAILER log
set_env PRICING true
set_env REDIS_ENABLED true
set_env RABBITMQ_ENABLED true
# The broker of docker-compose.yml (its defaults)
set_env RABBITMQ_HOST rabbitmq
set_env RABBITMQ_PORT 5672
set_env RABBITMQ_USER fotobook
set_env RABBITMQ_PASSWORD secret
set_env RABBITMQ_VHOST fotobook
set_env RABBITMQ_SSL false
set_env ADMIN_USERNAME e2e-admin
set_env ADMIN_PASSWORD "$(head -c 18 /dev/urandom | base64 | tr -d '/+=')"
echo "web/.env written for the E2E stack"
