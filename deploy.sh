#!/bin/bash

# Laravel Deployment Script for Shared Hosting
# Pulls code, installs dependencies, builds Vite/Tailwind assets, runs artisan, syncs public assets
# Usage: ./deploy.sh

set -e  # Exit on any error

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Configuration
PROJECT_DIR="$HOME/linkadi-web"
PUBLIC_HTML_DIR="$HOME/public_html"
BRANCH="main"

# Function to print colored messages
print_message() {
    echo -e "${GREEN}[INFO]${NC} $1"
}

print_error() {
    echo -e "${RED}[ERROR]${NC} $1"
}

print_warning() {
    echo -e "${YELLOW}[WARNING]${NC} $1"
}

# Function to check if command exists
command_exists() {
    command -v "$1" >/dev/null 2>&1
}

# Check if we're in the right directory or if project directory exists
if [ ! -d "$PROJECT_DIR" ]; then
    print_error "Project directory not found: $PROJECT_DIR"
    print_message "Please update PROJECT_DIR in the script or ensure the directory exists"
    exit 1
fi

# Navigate to project directory
cd "$PROJECT_DIR" || exit 1

print_message "Starting deployment process..."
print_message "Project directory: $PROJECT_DIR"
print_message "Public HTML directory: $PUBLIC_HTML_DIR"

# Step 1: Pull latest code from main branch
print_message "Step 1: Pulling latest code from $BRANCH branch..."
if git pull origin "$BRANCH"; then
    print_message "✓ Successfully pulled latest code"
else
    print_error "Failed to pull code from git"
    exit 1
fi

# Step 2: Install/Update Composer dependencies
print_message "Step 2: Installing/updating Composer dependencies..."
if command_exists composer; then
    composer install --no-dev --optimize-autoloader --no-interaction
    composer dump-autoload --optimize --no-dev
    print_message "✓ Composer dependencies installed"
else
    print_warning "Composer not found, skipping dependency installation"
fi

# Step 3: Build frontend assets (Vite / Tailwind)
print_message "Step 3: Building frontend assets..."
if command_exists npm; then
    if [ -f "package-lock.json" ]; then
        npm ci --no-audit --no-fund
    else
        npm install --no-audit --no-fund
    fi
    npm run build
    if [ ! -f "$PROJECT_DIR/public/build/manifest.json" ]; then
        print_error "Vite build failed: public/build/manifest.json not found"
        exit 1
    fi
    print_message "✓ Frontend assets built successfully"
elif [ -f "$PROJECT_DIR/public/build/manifest.json" ]; then
    print_warning "npm not found on server - using pre-built assets in public/build"
    print_warning "Make sure you uploaded a fresh 'public/build' from your local machine (npm run build)"
else
    print_error "npm not found AND no pre-built assets in public/build."
    print_error "On your LOCAL machine run 'npm run build', then upload the 'public/build' folder to:"
    print_error "  $PROJECT_DIR/public/build"
    print_error "Then re-run this script."
    exit 1
fi

# Step 4: Run Artisan commands
print_message "Step 4: Running Laravel Artisan commands..."

# Clear all caches first
print_message "  - Clearing application cache..."
php artisan cache:clear || print_warning "cache:clear failed"

print_message "  - Clearing config cache..."
php artisan config:clear || print_warning "config:clear failed"

print_message "  - Clearing route cache..."
php artisan route:clear || print_warning "route:clear failed"

print_message "  - Clearing view cache..."
php artisan view:clear || print_warning "view:clear failed"

# Optimize and cache
print_message "  - Caching configuration..."
php artisan config:cache || print_warning "config:cache failed"

print_message "  - Caching routes..."
php artisan route:cache || print_warning "route:cache failed"

print_message "  - Caching views..."
php artisan view:cache || print_warning "view:cache failed"

print_message "  - Optimizing application..."
php artisan optimize || print_warning "optimize failed"

# Run migrations so any new tables are created (--force for non-interactive/production)
print_message "  - Running database migrations (create/update tables)..."
php artisan migrate --force || print_warning "migrate failed"

# Step 5: Sync public assets to public_html
print_message "Step 5: Syncing public assets to public_html..."

if [ ! -d "$PUBLIC_HTML_DIR" ]; then
    print_error "Public HTML directory not found: $PUBLIC_HTML_DIR"
    print_message "Creating directory..."
    mkdir -p "$PUBLIC_HTML_DIR"
fi

# Create required directories in public_html
mkdir -p "$PUBLIC_HTML_DIR/images"
mkdir -p "$PUBLIC_HTML_DIR/build"
mkdir -p "$PUBLIC_HTML_DIR/js"

# Copy Vite build output (required for @vite CSS/JS on landing page)
if [ -d "$PROJECT_DIR/public/build" ]; then
    print_message "  - Syncing Vite build assets..."
    if command_exists rsync; then
        rsync -av --delete "$PROJECT_DIR/public/build/" "$PUBLIC_HTML_DIR/build/" || {
            print_warning "rsync failed for build assets, trying cp..."
            cp -r "$PROJECT_DIR/public/build/"* "$PUBLIC_HTML_DIR/build/" 2>/dev/null || true
        }
    else
        cp -r "$PROJECT_DIR/public/build/"* "$PUBLIC_HTML_DIR/build/" 2>/dev/null || true
    fi
    print_message "  ✓ Vite build assets synced"
else
    print_error "public/build directory not found. Run 'npm run build' before deploying."
    exit 1
fi

# Copy images
if command_exists rsync; then
    print_message "  - Using rsync to copy images..."
    rsync -av --delete "$PROJECT_DIR/public/images/" "$PUBLIC_HTML_DIR/images/" || {
        print_warning "rsync failed, trying cp..."
        cp -r "$PROJECT_DIR/public/images/"* "$PUBLIC_HTML_DIR/images/" 2>/dev/null || true
    }
else
    print_message "  - Using cp to copy images..."
    cp -r "$PROJECT_DIR/public/images/"* "$PUBLIC_HTML_DIR/images/" 2>/dev/null || true
fi

# Set proper permissions (adjust as needed for your hosting)
print_message "  - Setting permissions..."
chmod -R 755 "$PUBLIC_HTML_DIR/images" "$PUBLIC_HTML_DIR/build" "$PUBLIC_HTML_DIR/js" 2>/dev/null || print_warning "Could not set permissions"

print_message "✓ Images synced successfully"

# Copy standalone JavaScript files
if [ -d "$PROJECT_DIR/public/js" ]; then
    print_message "  - Syncing public/js files..."
    if command_exists rsync; then
        rsync -av --delete "$PROJECT_DIR/public/js/" "$PUBLIC_HTML_DIR/js/" || {
            print_warning "rsync failed for js files, trying cp..."
            cp -r "$PROJECT_DIR/public/js/"* "$PUBLIC_HTML_DIR/js/" 2>/dev/null || true
        }
    else
        cp -r "$PROJECT_DIR/public/js/"* "$PUBLIC_HTML_DIR/js/" 2>/dev/null || true
    fi
    print_message "  ✓ JavaScript files synced"
fi

# Step 6: Final optimizations
print_message "Step 6: Running final optimizations..."

# Clear opcache if available (may require sudo or specific permissions)
if command_exists php; then
    print_message "  - Clearing OPcache..."
    php -r "if (function_exists('opcache_reset')) { opcache_reset(); }" 2>/dev/null || print_warning "OPcache reset not available or failed"
fi

# Summary
print_message ""
print_message "=========================================="
print_message "Deployment completed successfully!"
print_message "=========================================="
print_message ""
print_message "Summary:"
print_message "  ✓ Code pulled from $BRANCH branch"
print_message "  ✓ Dependencies updated"
print_message "  ✓ Frontend assets built (Vite/Tailwind)"
print_message "  ✓ Laravel caches cleared and optimized"
print_message "  ✓ Database migrations run (tables created/updated)"
print_message "  ✓ Public assets synced to public_html (build, images, js)"
print_message ""
print_message "Next steps:"
print_message "  - Verify the application is working correctly"
print_message "  - Check logs if you encounter any issues: $PROJECT_DIR/storage/logs"
print_message ""
