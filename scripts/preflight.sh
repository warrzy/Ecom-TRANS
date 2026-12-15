#!/usr/bin/env bash
# ECOM TRANS — vérification de l'environnement (outils, services, réseau).
# Usage : scripts/preflight.sh [--no-network]
# Code de sortie : 0 si tous les éléments obligatoires sont présents.
set -uo pipefail

RED=$'\e[31m'; GREEN=$'\e[32m'; YELLOW=$'\e[33m'; RESET=$'\e[0m'
missing=0

ok()   { printf "  ${GREEN}✔${RESET} %-22s %s\n" "$1" "$2"; }
warn() { printf "  ${YELLOW}!${RESET} %-22s %s\n" "$1" "$2"; }
ko()   { printf "  ${RED}✘${RESET} %-22s %s\n" "$1" "$2"; missing=$((missing + 1)); }

tool() { # name required(1/0) version-cmd
    if command -v "$1" >/dev/null 2>&1; then ok "$1" "$(eval "$3" 2>/dev/null | head -1)"
    elif [ "$2" = 1 ]; then ko "$1" "introuvable (obligatoire)"
    else warn "$1" "introuvable (optionnel)"; fi
}

echo "Outils"
tool git 1 "git --version"
tool php 1 "php -r 'echo PHP_VERSION;'"
tool composer 1 "composer --version --no-ansi 2>/dev/null | grep -i version"
tool node 1 "node --version"
tool npm 1 "npm --version"
tool make 1 "make --version"
tool docker 0 "docker --version"
tool psql 0 "psql --version"
tool redis-cli 0 "redis-cli --version"

echo "Extensions PHP"
for ext in pdo_pgsql pgsql redis intl mbstring pcntl zip; do
    if php -m 2>/dev/null | grep -qi "^${ext}$"; then ok "$ext" "chargée"; else ko "$ext" "manquante"; fi
done

if php -r 'exit(version_compare(PHP_VERSION, "8.3.0", ">=") ? 0 : 1);'; then ok "php >= 8.3" "requis par composer.json"; else ko "php >= 8.3" "version insuffisante"; fi

echo "Services"
if [ -f .env ]; then
    if php artisan tinker --execute 'DB::select("select 1");' >/dev/null 2>&1; then ok "postgresql" "connexion OK"; else warn "postgresql" "connexion impossible (make up ou service postgresql start)"; fi
    if php artisan tinker --execute 'Illuminate\Support\Facades\Redis::ping();' >/dev/null 2>&1; then ok "redis" "connexion OK"; else warn "redis" "connexion impossible"; fi
else
    warn ".env" "absent — lancer make setup"
fi
if docker info >/dev/null 2>&1; then ok "docker daemon" "actif"; else warn "docker daemon" "inactif ou absent"; fi
if [ -d "${PLAYWRIGHT_BROWSERS_PATH:-$HOME/.cache/ms-playwright}" ]; then ok "navigateurs playwright" "${PLAYWRIGHT_BROWSERS_PATH:-$HOME/.cache/ms-playwright}"; else warn "navigateurs playwright" "absents — npx playwright install chromium"; fi

if [ "${1:-}" != "--no-network" ]; then
    echo "Réseau"
    for host in github.com api.github.com codeload.github.com packagist.org repo.packagist.org registry.npmjs.org registry-1.docker.io cdn.playwright.dev; do
        code=$(curl -s -o /dev/null -w '%{http_code}' --max-time 8 "https://${host}/" || true)
        if [ "$code" != "000" ] && [ "$code" != "403" ]; then ok "$host" "HTTP $code"; else warn "$host" "inaccessible (HTTP $code) — à autoriser"; fi
    done
fi

echo
if [ "$missing" -eq 0 ]; then echo "${GREEN}Environnement prêt.${RESET}"; else echo "${RED}${missing} élément(s) obligatoire(s) manquant(s).${RESET}"; fi
exit $(( missing > 0 ))
