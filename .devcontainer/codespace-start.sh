#!/usr/bin/env bash
# =====================================================================
# WEB-Interia - automaticky start pre GitHub Codespaces
# Spusta sa cez postStartCommand (kazdy start kontajnera)
# a postAttachCommand (kazde otvorenie/attach codespace).
# Skript je IDEMPOTENTNY - bezpecne ho mozno spustit opakovane.
# Zabezpeci:
#   1. PHP runtime (doinstaluje, ak chyba)
#   2. Bezici Laravel server na 0.0.0.0:8000
#   3. Verejny (public) port 8000
#   4. Vypis verejnej URL stranky
# =====================================================================

set -uo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

PORT="${WEB_PORT:-8000}"
LOG_FILE="/tmp/web-interia-artisan.log"
PID_FILE="/tmp/web-interia-artisan.pid"
LOCAL_URL="http://127.0.0.1:${PORT}"

log() { printf '[web-interia] %s\n' "$*"; }

# --- 1) PHP runtime ---------------------------------------------------
if ! command -v php >/dev/null 2>&1; then
  log "PHP chyba, instalujem runtime..."
  sudo apt-get update >/dev/null 2>&1 || true
  sudo apt-get install -y php-cli php-mbstring php-xml php-curl php-zip php-pgsql php-sqlite3 >/dev/null 2>&1 || true
fi

if ! command -v php >/dev/null 2>&1; then
  log "CHYBA: PHP sa nepodarilo nainstalovat."
  exit 1
fi

# --- Vyhladavanie produktov -------------------------------------------
start_search() {
  local mode binary i ready
  mode="$(php scripts/codespaces-meilisearch.php mode)" || {
    log "CHYBA: Nepodarilo sa zistit nastavenie vyhladavania."
    return 1
  }
  [[ "$mode" == "local" ]] || return 0
  (
    flock -x 9 || exit 1
    if curl -fsS -o /dev/null http://127.0.0.1:7700/health; then
      exit 0
    fi
    binary="$(command -v meilisearch)" || {
      log "CHYBA: Meilisearch nie je nainstalovany. Ukladanie produktov nebude fungovat."
      exit 1
    }
    log "Spustam lokalny Meilisearch."
    # Zamok patri iba startu, nie dlhodobo beziacemu procesu vyhladavania.
    setsid php scripts/codespaces-meilisearch.php serve "$binary" 9>&- </dev/null > /tmp/web-interia-meilisearch.log 2>&1 &
    ready=0
    for i in $(seq 1 30); do
      if curl -fsS -o /dev/null http://127.0.0.1:7700/health 2>/dev/null; then
        ready=1
        break
      fi
      sleep 1
    done
    if [[ "$ready" != "1" ]]; then
      log "CHYBA: Meilisearch neodpoveda; podrobnosti su v /tmp/web-interia-meilisearch.log."
      exit 1
    fi
    php artisan scout:sync-index-settings && php artisan scout:import 'App\Models\Product' || {
      log "CHYBA: Nepodarilo sa obnovit index produktov."
      exit 1
    }
  ) 9>/tmp/web-interia-meilisearch-start.lock
}

start_search || log "CHYBA: Vyhladavanie treba opravit pred ukladanim produktov."

# --- 2) Laravel server ------------------------------------------------
# Ukonci pripadny nespravny server na nasom porte (napr. python http.server).
while read -r pid; do
  kill "$pid" || exit 1
done < <(pgrep -u "$(id -u)" -fx "python3 -m http.server ${PORT}")

if pgrep -f "php artisan serve --host=0.0.0.0 --port=${PORT}" >/dev/null 2>&1; then
  log "Laravel server uz bezi."
else
  log "Spustam: php artisan serve --host=0.0.0.0 --port=${PORT}"
  setsid php artisan serve --host=0.0.0.0 --port="${PORT}" </dev/null >"${LOG_FILE}" 2>&1 &
  echo $! >"${PID_FILE}"
fi

# --- 3) Pockaj, kym server odpoveda -----------------------------------
ready=0
for _ in $(seq 1 60); do
  if curl -fsS -o /dev/null "${LOCAL_URL}" 2>/dev/null; then
    ready=1
    break
  fi
  sleep 1
done

if [[ "$ready" != "1" ]]; then
  log "CHYBA: Server neodpoveda na ${LOCAL_URL}. Posledne logy:"
  tail -n 20 "${LOG_FILE}" 2>/dev/null || true
  exit 1
fi
log "Server bezi: ${LOCAL_URL}"

# --- 4) Verejny port + URL (len v Codespaces) -------------------------
if [[ -z "${CODESPACE_NAME:-}" ]]; then
  log "Mimo Codespaces - port ${PORT} ostava lokalny."
  exit 0
fi

if ! command -v gh >/dev/null 2>&1; then
  log "gh CLI nie je dostupne - nastav port ${PORT} na Public rucne v paneli Ports."
  exit 0
fi

TOKEN="${GH_TOKEN:-${GITHUB_TOKEN:-}}"
if [[ -z "$TOKEN" ]]; then
  TOKEN="$(gh auth token 2>/dev/null || true)"
fi

if [[ -z "$TOKEN" ]]; then
  log "Token nie je dostupny - nastav port ${PORT} na Public rucne v paneli Ports."
  exit 0
fi

# Auto-forward portu moze meskat - visibility skusame opakovane.
for attempt in $(seq 1 15); do
  if GH_TOKEN="$TOKEN" gh codespace ports visibility -c "$CODESPACE_NAME" "${PORT}:public" >/dev/null 2>&1; then
    break
  fi
  if [[ "$attempt" == 15 ]]; then
    log "CHYBA: Port ${PORT} sa nepodarilo nastavit na Public. Over viditelnost v paneli Ports."
    exit 1
  fi
  sleep 2
done

PUBLIC_URL="$(GH_TOKEN="$TOKEN" gh codespace ports -c "$CODESPACE_NAME" --json sourcePort,browseUrl --jq ".[] | select(.sourcePort==${PORT}) | .browseUrl" 2>/dev/null || true)"

if [[ -n "$PUBLIC_URL" ]]; then
  log "Port ${PORT} je PUBLIC."
  log "OTVOR STRANKU TU: ${PUBLIC_URL}"
else
  log "Port ${PORT} nastaveny na public - URL najdes v paneli Ports."
fi

exit 0
