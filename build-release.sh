#!/bin/bash
# Build script for production release of Lunatec Article to Markdown plugin

set -e

echo "Building Lunatec Article to Markdown plugin for production..."

# Clean up any existing build directory
rm -rf build/
mkdir -p build/lunatec-article-to-markdown
mkdir -p build/lunatec-article-to-markdown/languages
mkdir -p build/lunatec-article-to-markdown/src

# Copy all necessary files for production
cp -r src/ build/lunatec-article-to-markdown/src/
cp -r languages/ build/lunatec-article-to-markdown/languages/
cp lunatec-article-to-markdown.php build/lunatec-article-to-markdown/
cp readme.txt build/lunatec-article-to-markdown/
cp composer.json build/lunatec-article-to-markdown/

# Install production dependencies only
cd build/lunatec-article-to-markdown
composer install --no-dev --optimize-autoloader --no-interaction

# Remove development-only vendor packages (ensure clean production build)
rm -rf vendor/phpunit/ 2>/dev/null || true
rm -rf vendor/nikic/php-parser/ 2>/dev/null || true  
rm -rf vendor/sebastian/ 2>/dev/null || true
rm -rf vendor/myclabs/deep-copy/ 2>/dev/null || true
rm -rf vendor/phar-io/ 2>/dev/null || true
rm -rf vendor/theseer/ 2>/dev/null || true

# Remove binary files (not permitted in WordPress.org)
rm -rf vendor/bin/ 2>/dev/null || true
rm -rf vendor/*/bin/ 2>/dev/null || true
find vendor/ -name "*.phar" -delete 2>/dev/null || true
find vendor/ -name "*.exe" -delete 2>/dev/null || true
find vendor/ -type f -perm +111 -not -name "*.php" -delete 2>/dev/null || true

# Remove development files
rm -f composer.lock
rm -f build-release.sh

cd ..

# Create the final ZIP for distribution
echo "Creating distribution ZIP..."
zip -r lunatec-article-to-markdown.zip lunatec-article-to-markdown/ -x "*/.*" "*/tests/*" "*/*.dist" "*/build-release.sh"

echo "✅ Production build complete!"
echo "📦 Distribution file: build/lunatec-article-to-markdown.zip"
echo ""
echo "This ZIP file contains only production dependencies and is ready for:"
echo "• WordPress.org plugin repository submission"
echo "• Manual installation on production sites"
echo "• Distribution to end users"