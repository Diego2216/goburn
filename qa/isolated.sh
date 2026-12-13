#!/usr/bin/env bash
# Run from the Core repository in a disposable Linux environment without external networking.
set -euo pipefail
umask 077
revision=6a39df0d5bcb3d3211a6b6f373fa7e35bbcaa6c9
qa=$(cd "$(dirname "$0")" && pwd)
missing=0
for tool in python3 git tar php mysqld mysql curl cmp; do
  command -v "$tool" >/dev/null || { echo "Missing $tool" >&2; missing=1; }
done
(( missing == 0 )) || exit 2
[[ $EUID != 0 && -d /sys/class/net && $(ls /sys/class/net) == lo ]] || {
  echo 'Requires non-root, disposable Linux with loopback only' >&2; exit 2;
}
php -r 'exit(extension_loaded("pdo_mysql") && PHP_VERSION_ID >= 80300 ? 0 : 2);'
case ${1:-} in
  --snapshot) [[ $(git get-tar-commit-id < /frontend.tar) == "$revision" ]] ;;
  '') git cat-file -e "$revision^{commit}" ;;
  *) exit 2 ;;
esac
tmp=$(mktemp -d /tmp/goburn.XXXXXXXX)
pid=''
cleanup() {
  if [[ -n $pid ]]; then
    kill "$pid" 2>/dev/null || true
    wait "$pid" || true
  fi
  rm -rf -- "$tmp"
}
trap cleanup EXIT
trap 'exit 130' INT TERM
mkdir "$tmp/src" "$tmp/data"
if [[ ${1:-} == --snapshot ]]; then
  tar -xf /frontend.tar -C "$tmp/src"
else
  git archive "$revision" app public deploy tests database config/database.example.php config/service.example.php config/meta.example.php | tar -x -C "$tmp/src"
fi
cd "$tmp/src"
export HOME="$tmp"
unset MYSQL_PWD MYSQL_HOST MYSQL_TCP_PORT MYSQL_UNIX_PORT MYSQL_TEST_LOGIN_FILE
echo "Frontend $revision"
python3 "$qa/schema.py" .
php -v
mysqld --no-defaults --version
find app public deploy tests -name '*.php' -print0 | xargs -0 -n1 php -l >/dev/null
php deploy/self-test.php
php tests/deploy_receipt.php
php -d disable_functions=mail,curl_exec tests/lastlink_offline.php
for test in integration_offline credentials_offline smtp_offline; do
  php -d disable_functions=mail,curl_exec "tests/$test.php"
done
php -d disable_functions=mail,curl_exec tests/meta_setup.php
php -d disable_functions=mail,curl_exec tests/meta_pagination.php
python3 deploy/build_ftp.py
python3 "$qa/package_check.py" dist/goburn-ftp.zip
python3 "$qa/test_package.py" dist/goburn-ftp.zip
socket="$tmp/mysql.sock"
opts=(--no-defaults --datadir="$tmp/data" --socket="$socket" --skip-networking --mysqlx=OFF --secure-file-priv=NULL --innodb-buffer-pool-size=64M --pid-file="$tmp/db.pid")
mysqld "${opts[@]}" --initialize-insecure
mysqld "${opts[@]}" &
pid=$!
client=(mysql --no-defaults --protocol=SOCKET --socket="$socket" -N -B)
root=("${client[@]}" -uroot)
for _ in {1..60}; do
  kill -0 "$pid"
  if "${root[@]}" -e 'SELECT 1' >/dev/null 2>&1; then break; fi
  sleep 1
done
[[ $("${root[@]}" -e 'SELECT @@socket') == "$socket" ]]
"${root[@]}" <<'SQL'
CREATE DATABASE goburn_test CHARACTER SET utf8mb4;
CREATE USER 'fixture'@'localhost' IDENTIFIED BY 'local-Fixture_8';
GRANT ALL ON `goburn\_test`.* TO 'fixture'@'localhost';
SQL
db() { MYSQL_PWD='local-Fixture_8' "${client[@]}" -ufixture goburn_test "$@"; }
[[ $(db -e 'SELECT DATABASE()') == goburn_test && -z $(db -e 'SHOW TABLES') ]]
for file in database/{001_initial,002_access,003_analysis_page,004_intelligence,005_creatives,006_observation_sources,007_member_credentials}.sql; do
  db < "$file"
done
mkdir -p config
printf '%s\n' "<?php return ['dsn'=>'mysql:unix_socket=$socket;dbname=goburn_test;charset=utf8mb4','user'=>'fixture','password'=>'local-Fixture_8'];" > config/database.php
printf '%s\n' "<?php return ['admin_email'=>'editor@example.invalid','mail_from'=>'go@example.invalid','lastlink_product'=>'test-product','webhook_key'=>str_repeat('0',32)];" > config/service.php
php deploy/schema-check.php "$PWD" | tee "$tmp/report"
[[ $(grep -c '^\[OK\]' "$tmp/report") == 16 ]]
for test in access member_credentials ui_dates intelligence creatives import_observations; do
  php -d disable_functions=mail "tests/$test.php"
done
bash tests/http.sh
echo 'Isolated suite passed'
