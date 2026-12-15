#!/bin/bash
# menjalankan seluruh pengujian otomatis memakai database sqlite sementara
# pemakaian: bash tests/jalankan_uji.sh
cd "$(dirname "$0")/.."
export DB_DRIVER=sqlite
export DB_PATH=/tmp/sialat_uji.sqlite
export APP_TODAY=2026-12-14
PORT=8099

rm -f $DB_PATH
php tests/buat_db_uji.php
php data/seed_users.php

nyalakan() { php -S 127.0.0.1:$PORT -t . > /tmp/sialat_server.log 2>&1 & SERVER=$!; sleep 1; }

nyalakan
php tests/uji_api.php http://127.0.0.1:$PORT
HASIL1=$?
kill $SERVER; wait $SERVER 2>/dev/null

nyalakan   # server dimulai ulang untuk TC-21
php tests/uji_api.php http://127.0.0.1:$PORT lanjut
HASIL2=$?
kill $SERVER; wait $SERVER 2>/dev/null

exit $((HASIL1 + HASIL2))
