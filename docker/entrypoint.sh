#!/bin/sh
set -eu

port="${PORT:-10000}"
case "$port" in
    ''|*[!0-9]*)
        echo "Invalid PORT setting" >&2
        exit 1
        ;;
esac

if [ "$port" -lt 1 ] || [ "$port" -gt 65535 ]; then
    echo "PORT out of range" >&2
    exit 1
fi

printf 'Listen %s\n' "$port" > /etc/apache2/ports.conf
exec apache2-foreground
