#!/usr/bin/env bash
# GoBurn: local, manually installed deployment controller. Never publish this file.
set -euo pipefail
umask 077
mode=--check
if [ "$#" -gt 0 ]; then mode="$1"; fi
case "$mode" in --check|--apply|--auto) ;; *) echo "Uso: $0 --check|--apply|--auto" >&2; exit 2;; esac
repo="$HOME/goburn-deploy"
web="$HOME/public_html"
app="$HOME/private/app"
state="$HOME/goburn-deploy-state"
branch=ftp-homologacao-auditoria
remote=git@github.com:Diego2216/goburn.git
php=/usr/bin/php8.5
for cmd in git ssh rsync flock find; do command -v "$cmd" >/dev/null || { echo "Ferramenta ausente: $cmd"; exit 1; }; done
[ -x "$php" ] && [ -d "$repo/.git" ] && [ -d "$web" ] && [ -d "$app" ] && [ -f "$web/_location.php" ] && [ -f "$HOME/private/config/database.php" ] && [ -f "$HOME/private/config/service.php" ] && [ -f "$HOME/.ssh/goburn_deploy" ] || { echo "Estrutura da hospedagem incompleta; nenhuma publicacao realizada."; exit 1; }
mkdir -p "$state/backups"
chmod 700 "$state" "$state/backups" "$repo"
exec 9>"$state/deploy.lock"
flock -n 9 || { echo "Outro deploy em andamento."; exit 0; }
export GIT_SSH_COMMAND="ssh -i \"$HOME/.ssh/goburn_deploy\" -o IdentitiesOnly=yes -o StrictHostKeyChecking=yes -o BatchMode=yes"
[ "$(git -C "$repo" remote get-url origin)" = "$remote" ] || { echo "Repositorio inesperado."; exit 1; }
[ "$(git -C "$repo" branch --show-current)" = "$branch" ] || { echo "Branch inesperada."; exit 1; }
[ -z "$(git -C "$repo" status --porcelain)" ] || { echo "Checkout com alteracoes locais; interrompido."; exit 1; }
git -C "$repo" fetch --no-tags origin "$branch"
git -C "$repo" merge --ff-only FETCH_HEAD
head="$(git -C "$repo" rev-parse HEAD)"
[ "$head" = "$(git -C "$repo" rev-parse FETCH_HEAD)" ] || { echo "Checkout divergente do remoto."; exit 1; }
if [ "$mode" = --auto ] && [ -f "$state/last-deployed" ] && [ "$(cat "$state/last-deployed")" = "$head" ]; then exit 0; fi
[ -f "$repo/site/index.php" ] && [ -f "$repo/site/_bootstrap.php" ] && [ -f "$repo/site/assets/site.css" ] && [ -f "$repo/goburn-private/app/common.php" ] || { echo "Pacote incompleto."; exit 1; }
[ -z "$(find "$repo/site" "$repo/goburn-private/app" -type l -print -quit)" ] || { echo "Links simbolicos nao permitidos no pacote."; exit 1; }
while IFS= read -r -d '' file; do "$php" -l "$file" >/dev/null; done < <(find "$repo/site" "$repo/goburn-private/app" -type f -name '*.php' -print0)
echo "PHP lint OK | commit $head"
opts=(-rt --checksum --omit-dir-times --itemize-changes)
public_excludes=(--exclude=/_location.php --exclude=/.git/ --exclude=/private/ --exclude=/config/ --exclude=/app/ --exclude=/sql/ --exclude=/goburn-private/)
if [ "$mode" = --check ]; then
  echo "SIMULACAO: arquivos publicos"
  rsync --dry-run "${opts[@]}" "${public_excludes[@]}" "$repo/site/" "$web/"
  echo "SIMULACAO: arquivos privados da aplicacao"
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
trap 'echo "Deploy interrompido; confira o backup indicado acima. Nao houve exclusao automatica." >&2' ERR
(
  umask 022
  rsync "${opts[@]}" "$repo/goburn-private/app/" "$app/"
  rsync "${opts[@]}" "${public_excludes[@]}" "$repo/site/" "$web/"
)
printf '%s\n' "$head" > "$state/last-deployed.tmp"
mv "$state/last-deployed.tmp" "$state/last-deployed"
trap - ERR
echo "DEPLOY OK: $head"
