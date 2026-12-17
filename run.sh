#!/usr/bin/env bash

set -euo pipefail

demo_dir="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)"
cd "$demo_dir"

url="http://127.0.0.1:8088"

usage() {
    cat <<'TEXT'
Aster Grievance Portal launcher

  ./run.sh            start the app against the existing demo database state
  ./run.sh --check    connection, database identity and row counts (read-only)
  ./run.sh --reset    recreate the tables and seed, then start the app
  ./run.sh --verify   exercise fn, all procedures, the view, self-join and
                      trigger, then start the app
  ./run.sh --help

Required environment (exported, or in ~/.config/aster-demo/env, which is
loaded automatically when DEMO_DB_PASS is not set):
  DEMO_DB_PASS   the demo database password (never printed)

Optional environment overrides:
  DEMO_DB_USER   the demo database login (default aster_demo)
  DEMO_DB_HOST   (default localhost)
  DEMO_DB_NAME   (default aster_demo)
  DEMO_PASSWORD  throwaway sign-in password (default DemoOnly!ChangeMe)
TEXT
}

die() {
    printf 'run.sh: %s\n' "$1" >&2
    exit 1
}

require_credentials() {
    # Fall back to a private per-user env file when the password is not already exported.
    local env_file="${DEMO_ENV_FILE:-$HOME/.config/aster-demo/env}"
    if [[ -z "${DEMO_DB_PASS:-}" && -r "$env_file" ]]; then
        # shellcheck disable=SC1090
        . "$env_file"
    fi

    : "${DEMO_DB_HOST:=localhost}"
    : "${DEMO_DB_NAME:=aster_demo}"
    : "${DEMO_DB_USER:=aster_demo}"
    export DEMO_DB_HOST DEMO_DB_NAME DEMO_DB_USER

    if [[ -z "${DEMO_DB_PASS:-}" ]]; then
        die "DEMO_DB_PASS is not set. Export the demo database password and re-run (see ./run.sh --help)."
    fi

    export DEMO_DB_PASS

    : "${DEMO_PASSWORD:=DemoOnly!ChangeMe}"
    export DEMO_PASSWORD
}

print_banner() {
    cat <<TEXT
Aster Grievance Portal — ${url}
  student@aster.example  (student)
  officer@aster.example  (Grievance Office)
  shared demo password: ${DEMO_PASSWORD}  (throwaway gate, also on the sign-in page)
Press Ctrl+C to stop.
TEXT
}

start_server() {
    print_banner
    exec php -S 127.0.0.1:8088 -t public
}

command=""
for argument in "$@"; do
    case "$argument" in
        --help | -h) usage; exit 0 ;;
        --check | --reset | --verify)
            [[ -z "$command" ]] || die "choose one option: --check, --reset, --verify or --help."
            command="$argument"
            ;;
        *) die "unknown option [${argument}]. Try ./run.sh --help." ;;
    esac
done

require_credentials

case "$command" in
    --check)
        exec php bin/db.php --check
        ;;
    --reset)
        php bin/db.php --apply --seed
        start_server
        ;;
    --verify)
        php bin/db.php --verify
        start_server
        ;;
    '')
        start_server
        ;;
esac
