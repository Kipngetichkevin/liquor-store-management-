#!/usr/bin/env bash
# Builds dist/LiquorStore-Setup-<version>.exe on Linux (or WSL on Windows).
#
# Needs: PHP 8.2+, composer, node/npm, python3, makensis (package "nsis") and micromamba.
#        pip install ziglang pefile pillow
#
# For one shop, fill in its details beforehand (never commit them):
#   MPESA_TILL=123456 SHOP_NAME="My Shop" OLD_COPY='D:\old-folder' ./desktop/build.sh
# To release an update: raise the number in desktop/VERSION, then run this again.
set -euo pipefail
cd "$(dirname "$0")/.."

VERSION=$(tr -d '[:space:]' < desktop/VERSION)
mkdir -p dist
WORK=$(mktemp -d)          # a new empty folder every time; nothing in the project is deleted
STAGE=$WORK/stage
OUTPUT=$PWD/dist/LiquorStore-Setup-$VERSION.exe
mkdir -p "$STAGE/www/public" "$STAGE/www/resources" "$STAGE/www/bootstrap/cache"

echo "1/4 Web app"
npm run css
# Only what the app needs: no .env, no database file, no uploads, no tests.
cp -r app config routes artisan composer.json composer.lock "$STAGE/www/"
cp bootstrap/*.php "$STAGE/www/bootstrap/"
cp -r resources/views resources/google-sheet.js "$STAGE/www/resources/"
mkdir "$STAGE/www/database" && cp -r database/migrations database/seeders database/factories "$STAGE/www/database/"
(cd public && cp -r assets images favicon.ico index.php robots.txt "$STAGE/www/public/")
composer install --working-dir="$STAGE/www" --no-dev --no-interaction --no-progress --optimize-autoloader

echo "2/4 PHP for Windows"
RUNTIME=${WINDOWS_RUNTIME_ENV:-$WORK/windows}
[ -d "$RUNTIME" ] || micromamba create -y -q -p "$RUNTIME" --platform win-64 -c conda-forge --override-channels php=8.5
python3 desktop/collect_runtime.py "$RUNTIME" "$STAGE/runtime"
cp desktop/php.ini desktop/compat.php "$STAGE/runtime/"

echo "3/4 Launcher"
python3 -c "from PIL import Image; Image.open('desktop/icon.png').convert('RGBA').save('$STAGE/app.ico', sizes=[(s, s) for s in (16, 32, 48, 64, 128, 256)])"
cp desktop/launcher.c desktop/launcher.rc "$STAGE/app.ico" "$WORK/"
# The picture beside the first and last page of the installer
python3 - "$WORK/side.bmp" <<'PY'
import sys
from PIL import Image
top, bottom = (131, 24, 80), (36, 7, 26)
strip = Image.new('RGB', (1, 314))
strip.putdata([tuple(round(a + (b - a) * y / 313) for a, b in zip(top, bottom)) for y in range(314)])
side = strip.resize((164, 314))
icon = Image.open('desktop/icon.png').convert('RGBA').resize((96, 96), Image.LANCZOS)
side.paste(icon, (34, 70), icon)
side.save(sys.argv[1])
PY
(cd "$WORK" && python3 -m ziglang rc launcher.rc launcher.res \
    && python3 -m ziglang cc -target x86_64-windows-gnu -O2 -s -municode -Wl,--subsystem,windows -Wall \
       launcher.c launcher.res -o launcher.exe -lws2_32 -lshell32 -lole32)
cp "$WORK/launcher.exe" "$STAGE/Liquor Store.exe"
cp desktop/prepare.php desktop/VERSION "$STAGE/"
if [ -n "${MPESA_TILL:-}" ]; then echo "$MPESA_TILL" > "$STAGE/till.txt"; fi

echo "4/4 Installer"
makensis -V2 -DSHOP_NAME="${SHOP_NAME:-}" -DTILL="${MPESA_TILL:-}" -DOLD_COPY="${OLD_COPY:-}" -DSIDE="$WORK/side.bmp" -DSTAGE="$STAGE" -DVERSION="$VERSION" -DOUTPUT="$OUTPUT" desktop/installer.nsi
ls -lh "$OUTPUT"
echo "Temporary build files are in $WORK"
