#!/bin/bash
# Fresh SQLite DB + PHP dev server + e2e run (needs php with pdo_sqlite, python3).
HERE="$(cd "$(dirname "$0")" && pwd)"
pkill -f "php -S 127.0.0.1:8099" 2>/dev/null; sleep .3
rm -f /tmp/e2e.db
python3 - "$HERE/sqlite_schema.sql" <<'PY'
import sqlite3, sys
c = sqlite3.connect('/tmp/e2e.db'); c.executescript(open(sys.argv[1]).read()); c.commit()
PY
export BLOG_DB_DSN=sqlite:/tmp/e2e.db BLOG_DB_USER= BLOG_DB_PASS=
cd "$HERE/.." && php bin/create_admin.php admin admin@example.com adminpass1 >/dev/null
php -S 127.0.0.1:8099 -t public >/tmp/php.log 2>&1 & PID=$!; sleep 1
python3 "$HERE/e2e.py"; RC=$?
kill $PID; grep -iE "warning|fatal|notice|deprecated" /tmp/php.log | head -5; exit $RC
