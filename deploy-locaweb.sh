#!/usr/bin/env bash
# Local controller: install outside public_html. Never publish secrets or run SQL migrations.
set -euo pipefail
umask 077
mode="${1:---check}"
case "$mode" in --check|--apply|--auto|--rollback) ;; *) echo "Uso: $0 --check|--apply|--auto|--rollback NOME_BACKUP" >&2; exit 2;; esac
repo="$HOME/goburn-deploy"
web="$HOME/public_html"
app="$HOME/private/app"
state="$HOME/goburn-deploy-state"
branch=ftp-homologacao-auditoria
remote=git@github.com:Diego2216/goburn.git
php=/usr/bin/php8.5
for cmd in git ssh rsync flock find curl realpath; do command -v "$cmd" >/dev/null || { echo "Ferramenta ausente: $cmd"; exit 1; }; done
[ -x "$php" ] && [ -d "$repo/.git" ] && [ -d "$web" ] && [ -d "$app" ] && [ -f "$web/_location.php" ] && [ -f "$HOME/private/config/database.php" ] && [ -f "$HOME/private/config/service.php" ] && [ -f "$HOME/.ssh/goburn_deploy" ] || { echo "Estrutura incompleta; nenhuma publicacao realizada."; exit 1; }
webReal="$(realpath "$web")"
for private in "$repo" "$app" "$state" "$HOME/private/config"; do
  case "$(realpath -m "$private")/" in "$webReal/"*) echo "Diretorio privado dentro da raiz web."; exit 1;; esac
done
mkdir -p "$state/backups"
chmod 700 "$state" "$state/backups" "$repo"
exec 9>"$state/deploy.lock"
flock -n 9 || { echo "Outro deploy em andamento."; exit 0; }
if [ "$mode" = --auto ]; then
  [ ! -f "$state/paused" ] || exit 0
  if [ -f "$state/deploy.log" ] && [ "$(wc -c < "$state/deploy.log")" -ge 262144 ]; then mv -f "$state/deploy.log" "$state/deploy.log.1"; fi
  exec >>"$state/deploy.log" 2>&1
fi
opts=(-rt --checksum --omit-dir-times --itemize-changes)
public_excludes=(--exclude=/_location.php --exclude=/.git/ --exclude=/private/ --exclude=/config/ --exclude=/app/ --exclude=/sql/ --exclude=/goburn-private/)
restore_files() {
  local backup="$1"
  (umask 022; rsync "${opts[@]}" "$backup/app/" "$app/" && rsync "${opts[@]}" "${public_excludes[@]}" "$backup/site/" "$web/")
}
if [ "$mode" = --rollback ]; then
  name="${2:-}"
  [[ "$name" =~ ^[0-9]{8}-[0-9]{6}-[A-Za-z0-9]+$ ]] || { echo "Informe o nome exato do backup."; exit 2; }
  backup="$state/backups/$name"
  [ ! -L "$backup" ] && [ -f "$backup/target-commit" ] && [ -d "$backup/site" ] && [ -d "$backup/app" ] || { echo "Backup invalido."; exit 1; }
  touch "$state/paused"
  restore_files "$backup"
  rm -f "$state/last-deployed"
  echo "Arquivos anteriores restaurados. Novos arquivos nao foram apagados; revise antes de retomar. Deploy automatico pausado."
  exit 0
fi
export GIT_SSH_COMMAND="ssh -i \"$HOME/.ssh/goburn_deploy\" -o IdentitiesOnly=yes -o StrictHostKeyChecking=yes -o BatchMode=yes"
[ "$(git -C "$repo" remote get-url origin)" = "$remote" ] || { echo "Repositorio inesperado."; exit 1; }
[ "$(git -C "$repo" branch --show-current)" = "$branch" ] || { echo "Branch inesperada."; exit 1; }
[ -z "$(git -C "$repo" status --porcelain)" ] || { echo "Checkout com alteracoes locais."; exit 1; }
git -C "$repo" fetch --quiet --no-tags origin "$branch"
git -C "$repo" merge --quiet --ff-only FETCH_HEAD
head="$(git -C "$repo" rev-parse HEAD)"
[ "$head" = "$(git -C "$repo" rev-parse FETCH_HEAD)" ] || { echo "Checkout divergente."; exit 1; }
if [ "$mode" = --auto ] && [ -f "$state/last-deployed" ] && [ "$(cat "$state/last-deployed")" = "$head" ]; then exit 0; fi
echo "$(date -Is) | commit $head"
for p in site/index.php site/_bootstrap.php site/assets/site.css goburn-private/app/common.php goburn-private/app/smtp.php schema-check.php self-test.php; do
  [ -f "$repo/$p" ] || { echo "Pacote incompleto: $p"; exit 1; }
done
[ -z "$(find "$repo/site" "$repo/goburn-private/app" -type l -print -quit)" ] || { echo "Links simbolicos nao permitidos."; exit 1; }
# Lint needs the PHP parser only: avoid loading optional CLI extensions.
# Functional checks below still use the normal hosting configuration.
ulimit -c 0 || true
lint_file() {
  local file="$1"
  echo "Validando sintaxe: $file"
  "$php" -n -l "$file" || { echo "Falha na validacao PHP: $file" >&2; return 1; }
}
while IFS= read -r -d '' file; do lint_file "$file"; done < <(find "$repo/site" "$repo/goburn-private/app" -type f -name '*.php' -print0)
lint_file "$repo/schema-check.php"
lint_file "$repo/self-test.php"
lint_file "$repo/smtp-test.php"
lint_file "$repo/configure-smtp.php"
echo "PHP lint OK"
"$php" "$repo/self-test.php"
"$php" "$repo/schema-check.php" "$HOME/private"
if [ "$mode" = --check ]; then
  rsync --dry-run "${opts[@]}" "${public_excludes[@]}" "$repo/site/" "$web/"
  rsync --dry-run "${opts[@]}" "$repo/goburn-private/app/" "$app/"
  echo "SIMULACAO OK: nenhum arquivo do site alterado."
  exit 0
fi
backup="$(mktemp -d "$state/backups/$(date +%Y%m%d-%H%M%S)-XXXXXX")"
mkdir -p "$backup/site" "$backup/app"
rsync -a "$web/" "$backup/site/"
rsync -a "$app/" "$backup/app/"
printf '%s\n' "$head" > "$backup/target-commit"
echo "Backup: $backup"
publish() {
  (umask 022; rsync "${opts[@]}" "$repo/goburn-private/app/" "$app/" && rsync "${opts[@]}" "${public_excludes[@]}" "$repo/site/" "$web/")
}
smoke() {
  local output="$state/home-check.tmp"
  curl -fsS --max-time 20 --location --max-redirs 2 --proto-redir '=https' "http://goburn.com.br/?deploy=$head" -o "$output" && grep -q 'GoBurn' "$output"
}
if ! publish || ! smoke; then
  touch "$state/paused"
  echo "Publicacao ou verificacao HTTP falhou; restaurando arquivos anteriores."
  restore_files "$backup" || echo "Restauracao incompleta. Backup preservado."
  rm -f "$state/last-deployed"
  exit 1
fi
printf '%s\n' "$head" > "$state/last-deployed.tmp"
mv "$state/last-deployed.tmp" "$state/last-deployed"
touch "$backup/complete"
rm -f "$state/paused" "$state/home-check.tmp"
# Keep the five most recent completed snapshots; failed snapshots are preserved.
n=0
while IFS= read -r name; do
  [[ "$name" =~ ^[0-9]{8}-[0-9]{6}-[A-Za-z0-9]+$ ]] || continue
  dir="$state/backups/$name"
  [ ! -L "$dir" ] && [ -f "$dir/complete" ] || continue
  n=$((n+1))
  if [ "$n" -gt 5 ]; then rm -rf -- "$dir"; fi
done < <(find "$state/backups" -mindepth 1 -maxdepth 1 -type d -printf '%f\n' | sort -r)
echo "DEPLOY OK: $head"
