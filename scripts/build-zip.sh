#!/usr/bin/env bash
# Construit le zip installable (Modules > Gestionnaire de modules > Installer
# un module) : build/saitoaidisclosure-VERSION.zip, avec le seul dossier
# saitoaidisclosure/ à la racine, comme PrestaShop l'attend.
#
# Usage : ./scripts/build-zip.sh

set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

./scripts/check-version-sync.sh >/dev/null
VERSION=$(grep -oP "\\\$this->version\s*=\s*'\K[0-9]+\.[0-9]+\.[0-9]+" saitoaidisclosure/saitoaidisclosure.php)

mkdir -p build
OUT="build/saitoaidisclosure-$VERSION.zip"
rm -f "$OUT"
zip -qr "$OUT" saitoaidisclosure -x '*.DS_Store' -x '*/.git*'
echo "$OUT"
