#!/usr/bin/env bash
# Pulls the live PHP admin-api backend (srv 38.242.195.0) down into this repo
# as a reference-only mirror at server/admin-api/, redacting the live DB
# password since this repo is public. Does NOT commit or push - review the
# diff and commit it yourself.
#
# Run this any time a server/admin-api/*.php file is edited directly on the
# server, so the mirror doesn't go stale. See server/admin-api/README.md.
#
# Usage: ./scripts/sync-admin-api.sh

set -euo pipefail

SERVER_HOST="38.242.195.0"
SERVER_PATH="/var/www/ngcosmetics.com.gh/admin-api"
REPO_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
LOCAL_PATH="$REPO_ROOT/server/admin-api"
TMP_DIR="$(mktemp -d)"

trap 'rm -rf "$TMP_DIR"' EXIT

echo "Pulling admin-api from root@$SERVER_HOST:$SERVER_PATH ..."
scp -o ConnectTimeout=10 -r "root@$SERVER_HOST:$SERVER_PATH" "$TMP_DIR/" >/dev/null

# Redact the live DB password before anything touches the repo.
PULLED_CONFIG="$TMP_DIR/admin-api/config.php"
if [ -f "$PULLED_CONFIG" ]; then
  python3 - "$PULLED_CONFIG" <<'PYEOF'
import re, sys
path = sys.argv[1]
with open(path) as f:
    content = f.read()
content = re.sub(
    r"define\('DB_PASS',\s*'[^']*'\);",
    "// REDACTED for this public repo - the real value only exists in\n"
    "// /var/www/ngcosmetics.com.gh/admin-api/config.php on srv 38.242.195.0.\n"
    "// Never put the live password back here.\ndefine('DB_PASS', 'REDACTED');",
    content,
)
with open(path, 'w') as f:
    f.write(content)
PYEOF
fi

# Replace the tracked *.php files with the freshly pulled set (this also
# removes anything deleted on the server), but never touch README.md.
find "$LOCAL_PATH" -maxdepth 1 -name '*.php' -delete
cp "$TMP_DIR/admin-api/"*.php "$LOCAL_PATH/"

echo
echo "Scanning for anything that still looks like a live secret..."
if grep -rEn "define\('[A-Z_]*(KEY|SECRET|TOKEN)'|AKIA[0-9A-Z]{16}|-----BEGIN" "$LOCAL_PATH" 2>/dev/null; then
  echo
  echo "^ WARNING: review the lines above before committing - this repo is PUBLIC."
else
  echo "Nothing suspicious found."
fi

echo
echo "Done. Changes to server/admin-api:"
cd "$REPO_ROOT"
git --no-pager diff --stat -- server/admin-api

echo
echo "Review with: git diff -- server/admin-api"
echo "Then commit: git add server/admin-api && git commit -m \"Sync admin-api from server\" && git push"
