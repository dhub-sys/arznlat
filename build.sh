#!/usr/bin/env bash
# Builds dist/pkg_greetings_<version>.zip (install it from Joomla: System → Install → Extensions).
set -euo pipefail
cd "$(dirname "$0")"
VERSION=$(sed -n 's:.*<version>\(.*\)</version>.*:\1:p' src/pkg_greetings.xml | head -1)
BUILD=$(mktemp -d)
trap 'rm -rf "$BUILD"' EXIT
mkdir -p "$BUILD/packages" dist
(cd src/com_greetings && zip -qrX "$BUILD/packages/com_greetings.zip" . -x '*.DS_Store')
(cd src/plg_task_greetings && zip -qrX "$BUILD/packages/plg_task_greetings.zip" . -x '*.DS_Store')
cp src/pkg_greetings.xml src/script.php "$BUILD/"
rm -f "dist/pkg_greetings_${VERSION}.zip"
(cd "$BUILD" && zip -qrX "$OLDPWD/dist/pkg_greetings_${VERSION}.zip" pkg_greetings.xml script.php packages)
echo "dist/pkg_greetings_${VERSION}.zip"
