#!/usr/bin/env bash
# Run only with the disposable configuration defined in the validation workflow.
set -euo pipefail
base=http://localhost:8098
scratch=$(mktemp -d)
trap 'rm -rf "$scratch"' EXIT
page="$scratch/body"
jar="$scratch/cookies"
touch "$jar"
get() { curl --fail --silent --show-error -c "$jar" -b "$jar" "$base/$1" > "$page"; }
field() { sed -n 's/.*name="csrf" value="\([^"]*\)".*/\1/p' "$page" | head -1; }
post() { curl --fail --silent --show-error -c "$jar" -b "$jar" --data-urlencode "csrf=$(field)" "${@:2}" "$base/$1" -o "$scratch/reply"; }
get ''
grep -q 'Inscrições em preparação' "$page"
get login.php
post login.php -d action=request -d email=editor@example.invalid
code=$(sed -n 's/.*Seu código de acesso: \([0-9a-f]*\).*/\1/p' "$GOBURN_TEST_MAIL")
test "${#code}" -eq 10
post login.php -d action=verify -d email=editor@example.invalid -d "code=$code"
get gestao.php
grep -q 'Indicadores operacionais' "$page"
get 'gestao.php?view=members'
grep -q 'Assinantes e direitos de acesso' "$page"
get admin.php
grep -q 'Nova análise' "$page"
post admin.php -d action=publish -d visibility=subscriber -d title=CURADORIA_EXCLUSIVA -d editorial_text=EXCLUSIVA_TESTE -d source_url=https://example.com -d niche=educacao -d language_code=pt -d funnel_type=quiz -d offer_market=BR -d product_type=digital
get painel.php
grep -q EXCLUSIVA_TESTE "$page"
get 'painel.php?funnel=quiz&niche=educacao&language=pt&offer_market=BR&product=digital'
grep -q EXCLUSIVA_TESTE "$page"
get 'painel.php?funnel=vsl'
! grep -q EXCLUSIVA_TESTE "$page" || exit 1
get 'painel.php'
id=$(sed -n 's/.*name="id" value="\([0-9]*\)".*/\1/p' "$page" | head -1)
test -n "$id"
get "analise.php?id=$id"
grep -q EXCLUSIVA_TESTE "$page"
get painel.php
post painel.php -d action=save -d "id=$id"
get 'painel.php?view=favorites'
grep -q EXCLUSIVA_TESTE "$page"
post 'painel.php?view=favorites' -d action=remove -d "id=$id"
get 'painel.php?view=favorites'
! grep -q EXCLUSIVA_TESTE "$page" || exit 1
get ''
! grep -q EXCLUSIVA_TESTE "$page" || exit 1
get admin.php
post admin.php -d action=publish -d visibility=public -d title=PUBLICA -d editorial_text=AMOSTRA_TESTE -d source_url=https://example.com
get ''
grep -q AMOSTRA_TESTE "$page"
get amostra.php
grep -q AMOSTRA_TESTE "$page"
! grep -q EXCLUSIVA_TESTE "$page" || exit 1
get admin.php
post admin.php -d action=draft -d visibility=public -d title=RASCUNHO -d editorial_text=RASCUNHO_INTERNO -d source_url=https://example.com
get painel.php
! grep -q RASCUNHO_INTERNO "$page" || exit 1
post login.php -d action=logout
test "$(curl -s -o /dev/null -w '%{http_code}' -b "$jar" "$base/painel.php")" = 303
test "$(curl -s -o /dev/null -w '%{http_code}' -X POST "$base/lastlink.php")" = 403
echo "Fluxo editorial, login e visibilidade validados."
