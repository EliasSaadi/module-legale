#!/usr/bin/env bash
set -euo pipefail

project_name=${1:-}
if [[ ! "$project_name" =~ ^module-legal-ci-[a-z0-9][a-z0-9_-]*$ ]]; then
    printf '%s\n' 'Indique un nom de projet unique commençant par module-legal-ci-.' >&2
    exit 2
fi

repository_root="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd -P)"
cd -- "$repository_root"

report_base="./tests/results-ci/$project_name"
mkdir -p "$report_base"
report_directory="$(mktemp -d "$report_base/run.XXXXXX")"
export LEGAL_TEST_REPORT_DIR="$report_directory"
printf 'Rapports de test dans %s\n' "$report_directory"

case "${OSTYPE:-}" in
    msys*|cygwin*) export LEGAL_TEST_USER="${LEGAL_TEST_USER:-0:0}" ;;
    *) export LEGAL_TEST_USER="${LEGAL_TEST_USER:-$(id -u):$(id -g)}" ;;
esac
report_log="$report_directory/compose.log"
compose=(docker compose --ansi never --env-file tests/docker.env.testing -p "$project_name" -f compose.yaml -f compose.test.yaml)

cleanup() {
    local suite_exit_code=$?
    trap - EXIT INT TERM
    if ! "${compose[@]}" down --remove-orphans --volumes --rmi local 2>&1 | tee -a "$report_log"; then
        if (( suite_exit_code == 0 )); then
            suite_exit_code=1
        fi
    fi
    exit "$suite_exit_code"
}

trap cleanup EXIT
trap 'exit 130' INT
trap 'exit 143' TERM
"${compose[@]}" up --build --abort-on-container-exit --exit-code-from qa 2>&1 | tee "$report_log"
