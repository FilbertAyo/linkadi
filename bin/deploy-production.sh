#!/usr/bin/env bash

set -Eeuo pipefail

PROJECT_DIR="${HOME}/linkadi-web"
PUBLIC_HTML_DIR="${HOME}/public_html"
COMPOSER="${HOME}/bin/composer"
BRANCH="main"
TARGET_SHA="${1:-}"
MAINTENANCE_ENABLED=false

log() {
    printf '[deploy] %s\n' "$1"
}

fail() {
    printf '[deploy] ERROR: %s\n' "$1" >&2
    exit 1
}

restore_application() {
    local exit_code=$?

    if [[ "$MAINTENANCE_ENABLED" == true ]]; then
        log "Taking the application out of maintenance mode..."
        php artisan up || true
    fi

    if (( exit_code != 0 )); then
        printf '[deploy] Deployment failed with exit code %s.\n' "$exit_code" >&2
    fi

    trap - EXIT
    exit "$exit_code"
}

verify_public_link() {
    local name="$1"
    local expected="${PROJECT_DIR}/public/${name}"
    local actual="${PUBLIC_HTML_DIR}/${name}"

    [[ -d "$expected" ]] || fail "Missing source directory: ${expected}"
    [[ -L "$actual" ]] || fail "${actual} must be a symbolic link. Refusing to replace it."
    [[ "$(readlink -f "$actual")" == "$(readlink -f "$expected")" ]] ||
        fail "${actual} points to the wrong location."
}

trap restore_application EXIT

[[ -d "${PROJECT_DIR}/.git" ]] || fail "Git repository not found at ${PROJECT_DIR}"
[[ -f "${PROJECT_DIR}/.env" ]] || fail "Production .env is missing."
[[ -x "$COMPOSER" ]] || fail "Composer is missing or not executable at ${COMPOSER}"
[[ -d "${PUBLIC_HTML_DIR}/storage" ]] || fail "Production upload directory is missing."
[[ ! -L "${PUBLIC_HTML_DIR}/storage" ]] ||
    fail "Production upload directory must remain a real directory, not a symbolic link."

verify_public_link build
verify_public_link images
verify_public_link js
verify_public_link scanner-libs

cd "$PROJECT_DIR"

[[ -z "$(git status --porcelain)" ]] ||
    fail "Server repository has local changes. Resolve them before deploying."
[[ "$(git branch --show-current)" == "$BRANCH" ]] ||
    fail "Server repository must be on the ${BRANCH} branch."

log "Fetching ${BRANCH} from GitHub..."
git fetch --prune origin "$BRANCH"

if [[ -z "$TARGET_SHA" ]]; then
    TARGET_SHA="$(git rev-parse "origin/${BRANCH}")"
fi

git cat-file -e "${TARGET_SHA}^{commit}" 2>/dev/null ||
    fail "Requested commit does not exist: ${TARGET_SHA}"
git merge-base --is-ancestor "$TARGET_SHA" "origin/${BRANCH}" ||
    fail "Requested commit is not part of origin/${BRANCH}."
git merge-base --is-ancestor HEAD "$TARGET_SHA" ||
    fail "Server HEAD cannot be fast-forwarded to the requested commit."

log "Enabling maintenance mode..."
php artisan down --retry=60
MAINTENANCE_ENABLED=true

log "Updating application code to ${TARGET_SHA}..."
git merge --ff-only "$TARGET_SHA"
[[ "$(git rev-parse HEAD)" == "$(git rev-parse "$TARGET_SHA")" ]] ||
    fail "Server did not reach the requested commit."

log "Installing production PHP dependencies..."
"$COMPOSER" install \
    --no-dev \
    --prefer-dist \
    --optimize-autoloader \
    --no-interaction \
    --no-progress

log "Clearing stale Laravel caches..."
php artisan optimize:clear

log "Applying pending database migrations..."
php artisan migrate --force

log "Seeding WhatsApp templates..."
php artisan db:seed --class=WhatsAppTemplateSeeder --force

log "Rebuilding production caches..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

log "Disabling maintenance mode..."
php artisan up
MAINTENANCE_ENABLED=false

log "Checking the application health endpoint..."
curl --fail --silent --show-error --max-time 30 https://linkadi.co.tz/up >/dev/null

trap - EXIT
log "Deployment completed at commit $(git rev-parse --short HEAD)."
