#!/bin/bash

# Build & commit compiled frontend assets for the npm-less production host.
# Run this on your LOCAL machine whenever you change CSS/JS, then deploy on the server.
# Usage: ./build-assets.sh ["optional commit message"]

set -e

GREEN='\033[0;32m'
RED='\033[0;31m'
YELLOW='\033[1;33m'
NC='\033[0m'

info()  { echo -e "${GREEN}[INFO]${NC} $1"; }
warn()  { echo -e "${YELLOW}[WARNING]${NC} $1"; }
error() { echo -e "${RED}[ERROR]${NC} $1"; }

cd "$(dirname "$0")"

if ! command -v npm >/dev/null 2>&1; then
    error "npm not found. Install Node.js locally to build assets."
    exit 1
fi

info "Building frontend assets (Vite/Tailwind)..."
npm run build

if [ ! -f "public/build/manifest.json" ]; then
    error "Build failed: public/build/manifest.json not found."
    exit 1
fi
info "✓ Assets built"

# Stage the build output (force, because public/build content may be gitignored elsewhere)
git add -f public/build

if git diff --cached --quiet; then
    warn "No asset changes to commit — build output is identical to the last commit."
    exit 0
fi

COMMIT_MSG="${1:-build: update compiled assets}"
info "Committing: $COMMIT_MSG"
git commit -m "$COMMIT_MSG"

info "Pushing to origin/main..."
git push origin main

info ""
info "=========================================="
info "Assets built, committed, and pushed."
info "=========================================="
info "GitHub Actions will deploy automatically after this push."
info "Watch: https://github.com/FilbertAyo/linkadi/actions"
