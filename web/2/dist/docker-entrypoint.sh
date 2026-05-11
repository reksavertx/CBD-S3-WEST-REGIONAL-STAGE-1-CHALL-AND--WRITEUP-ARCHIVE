#!/bin/sh
set -eu

export FLAG="${GZCTF_FLAG:-$FLAG}"

exec supervisord -c /etc/supervisor/conf.d/supervisord.conf
