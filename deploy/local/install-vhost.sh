#!/usr/bin/env bash
# One-off local setup for https://newsforge.test on macOS with Homebrew Apache,
# php-fpm and mkcert (mkcert -install done once). Run it yourself: it asks for
# sudo, because Apache's ssl/ and vhosts/ folders are root-owned and Apache
# runs as root for ports 80 and 443. Running it again is safe.
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
SSL=/opt/homebrew/etc/httpd/ssl
VHOSTS=/opt/homebrew/etc/httpd/extra/vhosts
tmp="$(mktemp -d)"
trap 'rm -rf "$tmp"' EXIT

mkdir -p "$ROOT/storage/logs/apache"

if [ ! -f "$SSL/newsforge-test.crt" ]; then
    mkcert -cert-file "$tmp/newsforge-test.crt" -key-file "$tmp/newsforge-test.key" newsforge.test
    sudo install -o root -g admin -m 0644 "$tmp/newsforge-test.crt" "$SSL/newsforge-test.crt"
    sudo install -o root -g admin -m 0600 "$tmp/newsforge-test.key" "$SSL/newsforge-test.key"
fi

sed "s#__ROOT__#$ROOT#g" "$ROOT/deploy/local/newsforge.test.conf" > "$tmp/newsforge.test.conf"
sudo install -o root -g admin -m 0644 "$tmp/newsforge.test.conf" "$VHOSTS/newsforge.test.conf"

grep -qE '^127\.0\.0\.1[[:space:]]+newsforge\.test$' /etc/hosts \
    || echo '127.0.0.1 newsforge.test' | sudo tee -a /etc/hosts >/dev/null

sudo /opt/homebrew/opt/httpd/bin/httpd -t
sudo /opt/homebrew/opt/httpd/bin/apachectl -k graceful

echo "https://newsforge.test is ready."
