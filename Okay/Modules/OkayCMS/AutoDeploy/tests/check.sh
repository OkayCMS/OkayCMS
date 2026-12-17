#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
php=${1:-php}
"$php" -v
for file in Helpers/DeployHelper.php Backend/Controllers/AutoDeployAdmin.php Controllers/BuildController.php Init/Init.php Backend/lang/*.php cli/*.php; do
    "$php" -l "$file"
done
"$php" bin/composer.phar --version
"$php" bin/phing.phar -version
"$php" bin/phing.phar -f build.xml vars
bash tests/sync.sh
