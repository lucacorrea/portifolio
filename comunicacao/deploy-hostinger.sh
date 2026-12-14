#!/usr/bin/env bash
set -Eeuo pipefail
umask 077
ROOT="$HOME/domains/secom.lucascorrea.pro"
REPO="$ROOT/.secom-source"
STATE="$ROOT/.secom-deploy"
MODE="${1:-sync}"
case "$MODE" in sync|--migrate) ;; *) echo 'Uso: deploy-secom.sh [--migrate]'; exit 2;; esac
cd "$ROOT"
[[ "$(pwd -P)" == "$ROOT" && -d "$REPO/.git" && -d "$ROOT/public_html" ]] || { echo 'Diretorio SECOM incorreto.'; exit 1; }
for cmd in git rsync php flock; do command -v "$cmd" >/dev/null || { echo "Falta comando: $cmd"; exit 1; }; done
mkdir -p "$STATE"
exec 9>"$STATE/lock"
flock -n 9 || exit 0
[[ "$(git -C "$REPO" remote get-url origin)" == 'https://github.com/lucacorrea/portifolio.git' ]] || { echo 'Repositorio inesperado.'; exit 1; }
[[ "$(git -C "$REPO" branch --show-current)" == main ]] || { echo 'Branch incorreta.'; exit 1; }
GIT_TERMINAL_PROMPT=0 git -C "$REPO" pull --ff-only origin main
SRC="$REPO/comunicacao/funcional"
# Nunca publicar a base antiga nem credenciais versionadas.
for f in public/index.php public/login.php app/workflow.php scripts/migrate.php database/003_workflow.sql .env.example; do
  [[ -f "$SRC/$f" ]] || { echo "Versao PHP nova ainda nao disponivel: $f"; exit 1; }
done
[[ ! -e "$SRC/.env" && ! -e "$SRC/config/local.php" ]] || { echo 'Credencial encontrada no repositorio. Interrompido.'; exit 1; }
[[ -f "$ROOT/.env" ]] || { echo 'Configure o .env privado na hospedagem primeiro.'; exit 1; }
[[ ! -L "$ROOT/.env" ]] || exit 1
chmod 600 "$ROOT/.env"
REV=$(git -C "$REPO" rev-parse HEAD:comunicacao/funcional)
SCHEMA=$(git -C "$REPO" rev-parse HEAD:comunicacao/funcional/database)
if [[ "$REV" == "$(cat "$STATE/revision" 2>/dev/null || true)" && "$MODE" == sync ]]; then echo 'SECOM sem alteracoes.'; exit 0; fi
if [[ "$SCHEMA" != "$(cat "$STATE/schema" 2>/dev/null || true)" && "$MODE" != --migrate ]]; then
  echo 'SQL novo ou primeira instalacao. Faca backup do banco e execute deploy-secom.sh --migrate manualmente.'; exit 1
fi
for d in app config database scripts tests public; do
  [[ -d "$SRC/$d" ]] || exit 1
  [[ -z "$(find "$SRC/$d" -type l -print -quit)" ]] || { echo 'Link simbolico na origem: interrompido.'; exit 1; }
  find "$SRC/$d" -type f -name '*.php' -print0 | xargs -0 -r -n1 php -l >/dev/null
  target="$ROOT/$d"; [[ "$d" != public ]] || target="$ROOT/public_html"
  [[ ! -L "$target" ]] || { echo 'Destino simbolico: interrompido.'; exit 1; }
done
mkdir -p "$ROOT/storage"
[[ ! -L "$ROOT/storage" ]] || exit 1
chmod 700 "$ROOT/storage"
# A migracao requer comando explicito. Nenhuma credencial vai ao GitHub.
if [[ "$MODE" == --migrate ]]; then
  TMP=$(mktemp -d "$STATE/migration.XXXXXX")
  trap 'rm -rf -- "$TMP"' EXIT
  cp -a "$SRC/app" "$SRC/config" "$SRC/database" "$SRC/scripts" "$TMP/"
  cp "$ROOT/.env" "$TMP/.env"; chmod 600 "$TMP/.env"
  php "$TMP/scripts/migrate.php"
  printf '%s\n' "$SCHEMA" > "$STATE/schema"
fi
# Backup privado do codigo anterior; nao copia o banco nem storage.
BACKUP=$(mktemp -d "$STATE/backup.XXXXXX")
for d in app config database scripts tests public_html; do
  [[ ! -d "$ROOT/$d" ]] || rsync -a --exclude=local.php "$ROOT/$d/" "$BACKUP/$d/"
done
# Sem --delete: arquivos locais nao versionados nao sao apagados.
for d in app config database scripts tests public; do
  target="$ROOT/$d"; [[ "$d" != public ]] || target="$ROOT/public_html"
  mkdir -p "$target"
  rsync -a --exclude=local.php --exclude=.env --exclude=.git --exclude=.well-known "$SRC/$d/" "$target/"
done
printf '%s\n' "$REV" > "$STATE/revision"
echo "SECOM atualizada: $REV. Backup do codigo: $BACKUP"
