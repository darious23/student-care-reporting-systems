#!/bin/sh
set -e
# Cloud hosts (Railway, Render, Fly.io, etc.) set PORT; default 80 for local Docker.
PORT="${PORT:-80}"
if [ -f /etc/apache2/ports.conf ]; then
	sed -i "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
fi
if [ -f /etc/apache2/sites-enabled/000-default.conf ]; then
	sed -i "s/<VirtualHost \\*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-enabled/000-default.conf
fi
exec apache2-foreground
