#!/usr/bin/env bash
# Repli lorsque packagist.org est inaccessible mais que GitHub l'est
# (voir tools/composer-mirror/README.md). Aucune vérification TLS n'est désactivée.
#
# Usage : tools/composer-mirror/make-mirror.sh [install|update]
set -euo pipefail
ROOT=$(cd "$(dirname "$0")/../.." && pwd)
MIRROR=${MIRROR_DIR:-$HOME/.cache/ecomtrans-composer-mirror}
MODE=${1:-install}
mkdir -p "$MIRROR/dist" "$MIRROR/cache"
cp "$(command -v composer)" "$MIRROR/composer.phar"
export COMPOSER_PHAR="$MIRROR/composer.phar" COMPOSER_ALLOW_SUPERUSER=1

# 1. Métadonnées depuis raw.githubusercontent.com + git ls-remote
PICKS=${PICKS:-3} php "$ROOT/tools/composer-mirror/build.php" "$ROOT/composer.json" "$MIRROR"

# 2. Dépôt local prioritaire (config globale : composer.json reste propre)
composer config -g repositories.packagist false
composer config -g repositories.ghlocal "{\"type\":\"composer\",\"url\":\"file://$MIRROR\",\"canonical\":true}"

cd "$ROOT"
if [ "$MODE" = update ]; then
    cp composer.lock /tmp/composer.lock.bak 2>/dev/null || true
    composer update --no-install --no-scripts --no-plugins
fi

# 3. Archives des versions verrouillées (clone git peu profond + git archive)
python3 - "$ROOT/composer.lock" "$MIRROR" <<'PY' | xargs -P 8 -n 4 bash -c '
    [ -s "$3" ] && exit 0
    d=$(mktemp -d); git clone -q --depth 1 --branch "$1" "$2" "$d/src" && git -C "$d/src" archive --format=zip --prefix=pkg/ -o "$3" HEAD; rm -rf "$d"' _
import json, sys, re
lock = json.load(open(sys.argv[1]))
for p in lock["packages"] + lock["packages-dev"]:
    name = p["name"].replace("/", "__")
    print(p["version"], p["source"]["url"], f"{sys.argv[2]}/dist/{name}@{p['version']}.zip", "x")
PY

# 4. Le lock pointe vers file:// pendant l'installation : on installe depuis le miroir
python3 - "$ROOT/composer.lock" "$MIRROR" <<'PY'
import json, sys
p, mirror = sys.argv[1], sys.argv[2]
lock = json.load(open(p))
for pk in lock["packages"] + lock["packages-dev"]:
    pk["dist"] = {"type": "zip", "url": f"file://{mirror}/dist/{pk['name'].replace('/', '__')}@{pk['version']}.zip", "reference": pk["source"]["reference"]}
json.dump(lock, open(p, "w"), indent=4); open(p, "a").write("\n")
PY
composer install --no-interaction

# 5. Le lock versionné garde les URL officielles GitHub (portable, identique à Packagist)
python3 "$ROOT/tools/composer-mirror/fixlock.py" composer.lock
echo "✔ Dépendances installées depuis le miroir GitHub ($MIRROR)"
