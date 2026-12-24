#!/bin/sh
set -eu

# Versions minimales validées avec l’image de production.
for runtime in "$@"; do
    case "$runtime" in
        php)
            php -r '
                if (PHP_VERSION_ID < 80429 || PHP_VERSION_ID >= 80500) {
                    fwrite(STDERR, "PHP 8.4.29 ou plus recent dans la branche 8.4 est requis; version actuelle: " . PHP_VERSION . PHP_EOL);
                    exit(1);
                }
            '
            ;;
        node)
            node -e '
                const [major, minor] = process.versions.node.split(".").map(Number);
                if (major !== 22 || minor < 24) {
                    console.error(`Node.js 22.24.0 ou plus recent dans la branche 22 est requis; version actuelle: ${process.version}`);
                    process.exit(1);
                }
            '
            ;;
        *)
            echo "Runtime inconnu: $runtime" >&2
            exit 2
            ;;
    esac
done
