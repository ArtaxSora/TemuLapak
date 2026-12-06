#!/bin/sh
set -eu
mkdir -p /tmp/temulapak/storage/framework/views /tmp/temulapak/storage/framework/cache/data /tmp/temulapak/storage/framework/sessions /tmp/temulapak/storage/logs /tmp/caddy/data /tmp/caddy/config
exec frankenphp run --config /etc/caddy/Caddyfile
