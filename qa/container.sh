#!/usr/bin/env bash
# Only pass the pinned frontend archive and the audited test runner into the VM.
set -euo pipefail
umask 077
qa=$(cd "$(dirname "$0")" && pwd)
cd "$qa/.."
revision=$(sed -n 's/^revision=//p' "$qa/isolated.sh")
[[ $revision =~ ^[a-f0-9]{40}$ ]]
case ${1:-run} in
  run|--prepare-only) ;;
  *) exit 2 ;;
esac
git cat-file -e "$revision^{commit}"
dir=$(mktemp -d /tmp/goburn-qa.XXXXXXXX)
trap 'rm -rf -- "$dir"' EXIT
mkdir "$dir/qa"
cp "$qa"/{isolated.sh,schema.py,package_check.py,package.sha256,test_package.py} "$dir/qa/"
git archive --format=tar "$revision" app public deploy database tests \
  config/database.example.php config/service.example.php config/meta.example.php > "$dir/frontend.tar"
[[ $(git get-tar-commit-id < "$dir/frontend.tar") == "$revision" ]]
python3 - "$dir/frontend.tar" <<'PY'
import sys,tarfile
from pathlib import PurePosixPath
with tarfile.open(sys.argv[1]) as tar:
    files=set()
    for entry in tar:
        path=PurePosixPath(entry.name)
        if path.is_absolute() or '..' in path.parts or not (entry.isdir() or entry.isfile()):
            sys.exit('Unexpected archive member')
        if entry.isdir(): continue
        if path.parts[0]=='config' and str(path) not in {
            'config/database.example.php','config/service.example.php','config/meta.example.php'}:
            sys.exit('Unexpected configuration')
        files.add(entry.name)
    required={'tests/'+name for name in ('access.php','member_credentials.php','ui_dates.php',
        'intelligence.php','creatives.php','import_observations.php','deploy_receipt.php',
        'meta_setup.php','meta_pagination.php','lastlink_offline.php','integration_offline.php','credentials_offline.php','smtp_offline.php','http.sh','http_fixture.php','http_router.php')}
    if required-files:
        sys.exit('Missing test inputs: '+str(sorted(required-files)))
    print('Prepared',len(required),'test files')
PY
mkdir "$dir/preflight"
tar xf "$dir/frontend.tar" -C "$dir/preflight"
bash -n "$dir/preflight/tests/http.sh"
python3 "$qa/schema.py" "$dir/preflight"
python3 "$dir/preflight/deploy/build_ftp.py"
python3 "$qa/package_check.py" "$dir/preflight/dist/goburn-ftp.zip"
python3 "$qa/test_package.py" "$dir/preflight/dist/goburn-ftp.zip"
if command -v node >/dev/null; then
  (cd "$dir/preflight" && node --test "$qa/forms.test.mjs")
else
  echo "SKIP: frontend form tests require Node 22+ on host" >&2
fi
echo "Archive ready: $revision"
if [[ ${1:-run} == --prepare-only ]]; then
  echo 'Preparation only. PHP/MySQL and HTTP have not run.'
  exit 0
fi
command -v docker >/dev/null || { echo 'Docker unavailable' >&2; exit 2; }
# No application or repository content enters the image build.
image=$(docker build --quiet - < "$qa/Dockerfile")
chmod 755 "$dir/qa"
chmod 444 "$dir/frontend.tar" "$dir/qa/"*
docker run --rm --network none --read-only --cap-drop ALL --security-opt no-new-privileges \
  --tmpfs /tmp:rw,nosuid,nodev,size=1024m,mode=1777 \
  --mount "type=bind,src=$dir/qa,dst=/qa,readonly" \
  --mount "type=bind,src=$dir/frontend.tar,dst=/frontend.tar,readonly" "$image"
