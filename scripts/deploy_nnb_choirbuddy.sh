#!/usr/bin/env bash
set -Eeuo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
ENV_FILE="${1:-$ROOT/deploy/hostinger.env}"
SKIP_TESTS="${SKIP_TESTS:-0}"
DRY_RUN="${DRY_RUN:-0}"

usage() {
  cat <<'HELP'
Usage:
  bash scripts/deploy_nnb_choirbuddy.sh [deploy/hostinger.env]

Deploys the PHP app to https://nnb.choirbuddy.com using the local-only
Hostinger settings in deploy/hostinger.env.

Set SKIP_TESTS=1 only when you intentionally need to bypass local/remote checks.
Set DRY_RUN=1 to validate the nnb.choirbuddy.com target without deploying.
HELP
}

if [[ "${1:-}" == "--help" || "${1:-}" == "-h" ]]; then
  usage
  exit 0
fi

if [[ ! -f "$ENV_FILE" ]]; then
  echo "Missing env file: $ENV_FILE" >&2
  echo "Create it from deploy/hostinger.env.example and fill in the Hostinger values." >&2
  exit 1
fi

# shellcheck disable=SC1090
source "$ENV_FILE"

: "${SITE_URL:?Missing SITE_URL in $ENV_FILE}"
: "${REMOTE_WEBROOT:?Missing REMOTE_WEBROOT in $ENV_FILE}"

EXPECTED_SITE_URL="https://nnb.choirbuddy.com"
EXPECTED_WEBROOT_FRAGMENT="/domains/nnb.choirbuddy.com/public_html"

if [[ "${SITE_URL%/}" != "$EXPECTED_SITE_URL" ]]; then
  echo "Refusing to deploy: SITE_URL must be $EXPECTED_SITE_URL" >&2
  echo "Current SITE_URL: ${SITE_URL%/}" >&2
  exit 1
fi

if [[ "$REMOTE_WEBROOT" != *"$EXPECTED_WEBROOT_FRAGMENT" ]]; then
  echo "Refusing to deploy: REMOTE_WEBROOT must target nnb.choirbuddy.com public_html." >&2
  echo "Expected fragment: $EXPECTED_WEBROOT_FRAGMENT" >&2
  echo "Current REMOTE_WEBROOT: $REMOTE_WEBROOT" >&2
  exit 1
fi

if [[ "$SKIP_TESTS" != "1" ]]; then
  echo "== Running local checks before deploy =="
  bash "$ROOT/scripts/test_all.sh"
fi

if [[ "$DRY_RUN" == "1" ]]; then
  echo "Dry run passed: $ENV_FILE targets $EXPECTED_SITE_URL and local checks passed."
  exit 0
fi

echo "== Deploying to $EXPECTED_SITE_URL =="
bash "$ROOT/scripts/deploy_hostinger_ssh.sh" "$ENV_FILE"

if [[ "$SKIP_TESTS" != "1" ]]; then
  echo "== Running remote smoke test =="
  bash "$ROOT/scripts/test_remote_after_deploy.sh" "$ENV_FILE"
else
  echo "Skipped local and remote checks because SKIP_TESTS=1."
fi

echo "NNB deploy complete: $EXPECTED_SITE_URL/"
