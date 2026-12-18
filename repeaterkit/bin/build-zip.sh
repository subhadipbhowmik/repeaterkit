#!/usr/bin/env bash
# RepeaterKit — Production Release Packaging Script
# Builds repeaterkit.zip excluding development and test files.

set -e

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PLUGIN_DIR="$(dirname "$SCRIPT_DIR")"
BUILD_DIR="$(dirname "$PLUGIN_DIR")/build"
ZIP_FILE="$BUILD_DIR/repeaterkit.zip"

echo "=== Building RepeaterKit Release ZIP ==="

mkdir -p "$BUILD_DIR"
rm -f "$ZIP_FILE"

cd "$(dirname "$PLUGIN_DIR")"

zip -r "$ZIP_FILE" repeaterkit \
    -x "repeaterkit/.git*" \
    -x "repeaterkit/.github*" \
    -x "repeaterkit/.phpunit*" \
    -x "repeaterkit/poc*" \
    -x "repeaterkit/tests*" \
    -x "repeaterkit/bin*" \
    -x "repeaterkit/docs*" \
    -x "repeaterkit/CODE_OF_CONDUCT.md" \
    -x "repeaterkit/CONTRIBUTING.md" \
    -x "repeaterkit/SECURITY.md" \
    -x "repeaterkit/composer.json" \
    -x "repeaterkit/composer.lock" \
    -x "repeaterkit/package*.json" \
    -x "repeaterkit/node_modules*" \
    -x "repeaterkit/vendor*" \
    -x "repeaterkit/phpcs.xml.dist" \
    -x "repeaterkit/phpunit.xml.dist" \
    -x "repeaterkit/*.zip" \
    -x "*.DS_Store"

echo "Release package created successfully: $ZIP_FILE"
