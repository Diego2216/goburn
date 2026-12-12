#!/usr/bin/env bash
# Offline package-only pass, without checkout changes or private configuration.
set -euo pipefail
umask 077
qa=$(cd "$(dirname "$0")" && pwd)
revision=$(sed -n 's/^revision=//p' "$qa/isolated.sh")
[[ $revision =~ ^[a-f0-9]{40}$ ]] || exit 2
git cat-file -e "$revision^{commit}"
tmp=$(mktemp -d /tmp/goburn-package.XXXXXXXX)
trap 'rm -rf -- "$tmp"' EXIT
git archive "$revision" app public deploy database config/database.example.php config/service.example.php config/meta.example.php | tar -x -C "$tmp"
python3 "$qa/schema.py" "$tmp"
python3 "$tmp/deploy/build_ftp.py"
python3 "$qa/package_check.py" "$tmp/dist/goburn-ftp.zip"
python3 "$qa/test_package.py" "$tmp/dist/goburn-ftp.zip"
