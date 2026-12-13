#!/usr/bin/env bash
# Invoked only by the disposable loopback QA runner.
set -euo pipefail
umask 077
cd "$(dirname "$0")/.."
[[ $(pwd -P) =~ ^/tmp/goburn\.[A-Za-z0-9]+/src$ && $EUID != 0 && $(ls /sys/class/net) == lo ]] || exit 2
export GOBURN_HTTP_FIXTURE=1
export GOBURN_HTTP_NONCE="$(php -r 'echo bin2hex(random_bytes(16));')"
php tests/http_fixture.php seed
scratch=$(mktemp -d)
pid=''
cleanup(){ if [[ -n "$pid" ]]; then kill "$pid" 2>/dev/null || true; wait "$pid" 2>/dev/null || true; fi; rm -rf -- "$scratch"; }
trap cleanup EXIT
port=$(python3 -c 'import socket;s=socket.socket();s.bind(("127.0.0.1",0));print(s.getsockname()[1]);s.close()')
mkdir "$scratch/sessions"
php -d "session.save_path=$scratch/sessions" -d disable_functions=mail,curl_exec -S "127.0.0.1:$port" -t public tests/http_router.php >"$scratch/server.log" 2>&1 &
pid=$!
base="http://localhost:$port"
page="$scratch/body"; headers="$scratch/headers"; jar="$scratch/admin"
touch "$jar"
request(){ local target="$1"; shift; curl --silent --show-error --noproxy '*' --proto '=http' --max-time 10 --resolve "localhost:$port:127.0.0.1" -c "$jar" -b "$jar" -D "$headers" -o "$page" -w '%{http_code}' "$base/$target" "$@"; }
ready=0
for _ in {1..40}; do
  kill -0 "$pid"
  if [[ $(request __fixture_ready 2>/dev/null || true) == 200 ]] && grep -Fqi "X-GoBurn-Fixture: $GOBURN_HTTP_NONCE" "$headers"; then ready=1; break; fi
  sleep .1
done
[[ $ready == 1 ]]
status(){ local expected="$1"; shift; local actual; actual=$(request "$@"); [[ "$actual" == "$expected" ]] || { echo "HTTP mismatch on $1: expected $expected, got $actual" >&2; exit 1; }; }
get(){ status 200 "$1"; }
field(){ sed -n 's/.*name="csrf" value="\([0-9a-f]*\)".*/\1/p' "$page" | head -1; }
post(){ local expected="$1" target="$2" csrf; shift 2; csrf=$(field); [[ $csrf =~ ^[a-f0-9]{64}$ ]]; status "$expected" "$target" --data-urlencode "csrf=$csrf" "$@"; }
location(){ grep -Eqi "^Location: $1[[:space:]]*$" "$headers"; }
present(){ grep -Fq "$1" "$page"; }
absent(){ if grep -Fq "$1" "$page"; then echo "Unexpected content: $1" >&2; exit 1; fi; }
get ''
present 'Inscrições em preparação'
status 303 painel.php; location 'login.php'
status 303 meta-integracao.php; location 'login\.php\?mode=admin'
get login.php
grep -Ei '^Set-Cookie: GOBURNSESSID=.*secure.*HttpOnly' "$headers" >/dev/null
post 403 login.php -H 'X-Fixture-Insecure: 1' -d action=login
get login.php
status 403 login.php -d action=login -d csrf=invalid
get login.php
post 303 login.php -d action=login -d email=editor@example.invalid -d password=fixture-admin-2026
location 'gestao.php'
get gestao.php
# Only synthetic data in the disposable config directory. Never call the provider.
meta=meta-integracao.php
token="fixture-$GOBURN_HTTP_NONCE"
[[ ! -e config/meta.php && ! -L config/meta.php ]]
cp config/service.php "$scratch/service.before"
get integracoes.php
present 'href="meta-integracao.php"'
get "$meta"
present 'Configuração pendente.'
grep -Eqi '^Cache-Control: .*no-store' "$headers"
post 403 "$meta" -H 'X-Fixture-Insecure: 1' -d action=save -d "token=$token" -d version=v99.0
status 403 "$meta" -d csrf=invalid -d action=save -d "token=$token" -d version=v99.0
[[ ! -e config/meta.php ]]
get "$meta"
post 303 "$meta" -d action=save -d "token=$token" -d version=v99.0
location 'meta-integracao\.php\?saved=1'
[[ -f config/meta.php && ! -L config/meta.php ]]
php -r 'exit((fileperms("config/meta.php") & 0777) === 0600 ? 0 : 1);'
grep -Fq "$token" config/meta.php
cp config/meta.php "$scratch/meta.saved"
get "$meta?saved=1"
present 'Configuração presente'
absent "$token"
post 200 "$meta" -d action=save -d "token=$token" -d version=invalid
present 'Confira o token'
absent "$token"
post 200 "$meta" -d action=test -d country=PT -d page_id=123
present 'Confirme que a consulta oficial está autorizada.'
for market in BR US; do
  post 200 "$meta" -d action=test -d authorized=1 -d "country=$market" -d page_id=123
  present 'Mercado sem cobertura comercial oficial.'
  absent "$token"
done
cmp config/meta.php "$scratch/meta.saved"
cmp config/service.php "$scratch/service.before"
# Admin-only local link review. Do not follow any external links.
get importar.php
ref='https://www.facebook.com/ads/library/?id=901234567890&view_all_page_id=9012'
post 200 importar.php -d action=links --data-urlencode "links=$ref"
present 'Confirme a autorização.'
preview_links(){
  post 200 importar.php -d action=links -d authorized=yes --data-urlencode "links=$1"
  preview=$(sed -n 's/.*name="preview" value="\([a-f0-9]*\)".*/\1/p' "$page")
  [[ $preview =~ ^[a-f0-9]{32}$ ]]
}
save_batch(){
  post 200 importar.php -d action=drafts -d authorized=yes -d "preview=$preview"
}
preview_links "$ref"$'\n'"$ref"
present 'Referências únicas: 1.'
present 'view_all_page_id%3D9012'
post 200 importar.php -d action=drafts -d "preview=$preview"
present 'Valide novamente'
save_batch
present 'Novos rascunhos: 1.'
draft=$(sed -n 's/.*admin.php?id=\([0-9]*\)">Editar análise.*/\1/p' "$page")
[[ $draft =~ ^[0-9]+$ ]]
save_batch
present 'Valide novamente'
preview_links "$ref"
save_batch
present 'Novos rascunhos: 0.'
present 'Referências já cadastradas: 1.'
preview_links "https://facebook.com/ads/library/?id=901234567891"$'\n'"$ref"9
save_batch
present 'já está associado a outra página'
get "admin.php?id=$draft"
present 'Anúncio Meta 901234567890'
present 'value="9012"'
get 'admin.php?status=draft&q=901234567891'
absent 'Anúncio Meta 901234567891'
get admin.php
post 303 admin.php -d action=publish -d visibility=subscriber -d title=CURADORIA_EXCLUSIVA -d editorial_text=EXCLUSIVA_HTTP_TESTE -d source_url=https://example.invalid -d niche=educacao -d language_code=pt -d funnel_type=quiz -d offer_market=BR -d product_type=digital
id=$(sed -n 's/^Location: admin.php?id=\([0-9]*\)&saved=1.*/\1/Ip' "$headers")
[[ $id =~ ^[0-9]+$ ]]
get admin.php
post 303 admin.php -d action=publish -d visibility=public -d title=PUBLICA_HTTP -d editorial_text=AMOSTRA_HTTP_TESTE -d source_url=https://example.invalid -d niche=educacao -d language_code=pt -d funnel_type=quiz -d offer_market=BR -d product_type=digital
get admin.php
post 303 admin.php -d action=draft -d visibility=public -d title=RASCUNHO_HTTP -d editorial_text=RASCUNHO_HTTP_TESTE -d source_url=https://example.invalid
jar="$scratch/member"; touch "$jar"
get ''
present 'PUBLICA_HTTP'; absent 'EXCLUSIVA_HTTP_TESTE'; absent 'RASCUNHO_HTTP_TESTE'
get amostra.php
present 'AMOSTRA_HTTP_TESTE'; absent 'EXCLUSIVA_HTTP_TESTE'
status 303 "analise.php?id=$id"; location 'login.php'
get login.php
post 303 login.php -d action=login -d email=member-http@example.invalid -d password=fixture-temp-2026
location 'login.php'
status 303 painel.php; location 'login.php'
get login.php
present 'Crie sua senha definitiva'
post 303 login.php -d action=change -d password=fixture-member-2026 -d confirm=fixture-member-2026
location 'painel.php'
get painel.php
present 'EXCLUSIVA_HTTP_TESTE'; absent 'RASCUNHO_HTTP_TESTE'; absent 'Anúncio Meta 901234567890'
get 'painel.php?funnel=quiz&niche=educacao&language=pt&offer_market=BR&product=digital'
present 'EXCLUSIVA_HTTP_TESTE'
get 'painel.php?funnel=vsl'
absent 'EXCLUSIVA_HTTP_TESTE'
get "analise.php?id=$id"; present 'EXCLUSIVA_HTTP_TESTE'
get painel.php
post 303 painel.php -d action=save -d "id=$id"
get 'painel.php?view=favorites'; present 'EXCLUSIVA_HTTP_TESTE'
post 303 'painel.php?view=favorites' -d action=remove -d "id=$id"
get 'painel.php?view=favorites'; absent 'EXCLUSIVA_HTTP_TESTE'
status 403 gestao.php
status 403 importar.php
status 403 integracoes.php
status 403 "$meta"
absent "$token"
get painel.php
post 403 "$meta" -d action=save -d version=v98.0 -d "token=other-$token"
cmp config/meta.php "$scratch/meta.saved"
cmp config/service.php "$scratch/service.before"
get painel.php
post 303 login.php -d action=logout
status 303 painel.php; location 'login.php'
get login.php
post 303 login.php -d action=login -d email=member-http@example.invalid -d password=fixture-member-2026
location 'painel.php'
php tests/http_fixture.php revoke
status 303 painel.php; location 'login.php'
status 403 lastlink.php -d '{}'
echo 'HTTP fixture: login, troca, CSRF, papeis, editorial, favoritos, logout e revogacao OK; TLS simulado, sem envio.'
