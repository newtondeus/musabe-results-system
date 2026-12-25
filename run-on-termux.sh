#!/usr/bin/env bash
# ============================================================================
# Musabe Girls Secondary School - Results System
# One-command Android Termux runner (PHP + MariaDB on http://127.0.0.1:8000)
# ============================================================================
set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PORT="${PORT:-8000}"
cd "$APP_DIR"

echo "==> Updating Termux packages and installing PHP + MariaDB..."
pkg update -y
pkg install -y php mariadb

# Initialize MariaDB data directory on first run
if [ ! -d "$PREFIX/var/lib/mysql/mysql" ]; then
    echo "==> Initializing MariaDB data directory..."
    mariadb-install-db
fi

LOG_FILE="${TMPDIR:-$PREFIX/tmp}/mariadb.log"
mkdir -p "$(dirname "$LOG_FILE")" "$PREFIX/var/run"

# Start MariaDB daemon if not already running
if ! pgrep -x mariadbd >/dev/null 2>&1 && ! pgrep -x mysqld >/dev/null 2>&1; then
    echo "==> Starting MariaDB..."
    mariadbd-safe --datadir="$PREFIX/var/lib/mysql" >"$LOG_FILE" 2>&1 &
    for i in $(seq 1 15); do
        if mariadb-admin ping --silent >/dev/null 2>&1; then
            break
        fi
        sleep 1
    done
fi

if ! mariadb-admin ping --silent >/dev/null 2>&1; then
    echo "ERROR: MariaDB failed to start. Log ($LOG_FILE):"
    cat "$LOG_FILE" || true
    exit 1
fi

echo "==> Importing schema & creating app database user..."
TERMUX_USER="$(id -un)"
MARIADB_CMD=()

for candidate in "root" "$TERMUX_USER" ""; do
    if [ -n "$candidate" ]; then
        CMD=(mariadb -u "$candidate")
    else
        CMD=(mariadb)
    fi
    if "${CMD[@]}" -e "CREATE DATABASE IF NOT EXISTS \`musabe_results\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;" >/dev/null 2>&1; then
        MARIADB_CMD=("${CMD[@]}")
        echo "    Connected as: ${candidate:-default}"
        break
    fi
done

if [ ${#MARIADB_CMD[@]} -eq 0 ]; then
    echo "ERROR: Could not find a MariaDB account with CREATE DATABASE privileges."
    echo "Try resetting Termux MariaDB once with:"
    echo "  pkill mariadbd || true"
    echo "  rm -rf \"\$PREFIX/var/lib/mysql\""
    echo "  mariadb-install-db --auth-root-authentication-method=normal"
    echo "  ./run-on-termux.sh"
    exit 1
fi

"${MARIADB_CMD[@]}" musabe_results < "$APP_DIR/database/schema.sql"
"${MARIADB_CMD[@]}" <<'SQL'
CREATE USER IF NOT EXISTS 'musabe_user'@'127.0.0.1' IDENTIFIED BY 'musabe_pass_2026';
CREATE USER IF NOT EXISTS 'musabe_user'@'localhost' IDENTIFIED BY 'musabe_pass_2026';
GRANT ALL PRIVILEGES ON `musabe_results`.* TO 'musabe_user'@'127.0.0.1';
GRANT ALL PRIVILEGES ON `musabe_results`.* TO 'musabe_user'@'localhost';
FLUSH PRIVILEGES;
SQL

echo ""
echo "================================================================"
echo "  Musabe Girls Results System is starting!"
echo "  Open in your phone browser: http://127.0.0.1:${PORT}"
echo ""
echo "  Default logins:"
echo "    Admin:   admin  / Admin@2026"
echo "    Teacher: baraka / Teacher@2026"
echo "    Student: amina  / Student@2026"
echo "  Press Ctrl+C to stop the server."
echo "================================================================"
echo ""

export DB_HOST=127.0.0.1
export DB_PORT=3306
export DB_NAME=musabe_results
export DB_USER=musabe_user
export DB_PASS=musabe_pass_2026

cd "$APP_DIR"
exec php -S "127.0.0.1:${PORT}"
