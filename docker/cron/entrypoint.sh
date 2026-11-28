#!/bin/sh
set -e

# crond (busybox) nie przekazuje zadaniom zmiennych środowiskowych kontenera,
# więc zapisujemy potrzebne zmienne do pliku, który zadanie wczytuje przed startem.
env | grep -E '^(DB_|APP_|MAIL_)' \
    | sed "s/'/'\\\\''/g; s/^\([^=]*\)=\(.*\)$/export \1='\2'/" \
    > /etc/cron.env
chmod 0600 /etc/cron.env

echo "cron: zadanie scripts/cron.php co 5 minut, log w storage/logs/cron.log"

exec crond -f -l 8
