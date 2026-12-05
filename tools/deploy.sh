#!/usr/bin/env bash
# Deploy the theme (and optionally the seed) to the Hostinger test site.
#   bash tools/deploy.sh            theme only
#   bash tools/deploy.sh --seed     theme, then content/media upload and the seed run
#   AP_ONLY=pages,menus bash tools/deploy.sh --seed   run only some seed steps
set -euo pipefail
cd "$(dirname "$0")/.."

SITE=quick-plum-meerkat-93.hostingersite.com
SSH=(ssh -i ~/.ssh/hostinger_prairienorth -p 65002 -o BatchMode=yes u179063879@82.29.199.208)
SCP=(scp -i ~/.ssh/hostinger_prairienorth -P 65002 -o BatchMode=yes -q)
WP_ROOT="domains/$SITE/public_html"

tar -czf build/theme.tgz -C theme advanced-plumbing
"${SCP[@]}" build/theme.tgz u179063879@82.29.199.208:ap-theme.tgz
"${SSH[@]}" "set -e; cd $WP_ROOT/wp-content/themes && rm -rf advanced-plumbing && tar -xzf ~/ap-theme.tgz && rm ~/ap-theme.tgz && cd ~/$WP_ROOT && wp theme activate advanced-plumbing >/dev/null && wp transient delete --all >/dev/null && echo 'theme deployed'"

if [[ "${1:-}" == "--seed" ]]; then
	rm -rf build/seed && mkdir -p build/seed
	cp seed/seed.php build/seed/
	cp -r build/content build/seed/content
	cp -r build/media build/seed/media
	tar -czf build/seed.tgz -C build seed
	"${SCP[@]}" build/seed.tgz u179063879@82.29.199.208:ap-seed.tgz
	"${SSH[@]}" "set -e; rm -rf ~/ap-seed && mkdir -p ~/ap-seed && tar -xzf ~/ap-seed.tgz -C ~/ap-seed --strip-components=1 && rm ~/ap-seed.tgz && cd ~/$WP_ROOT && AP_SEED_DIR=\$HOME/ap-seed AP_ONLY='${AP_ONLY:-}' wp eval-file ~/ap-seed/seed.php"
fi

# Clear the page cache (LiteSpeed) so changes show at once.
"${SSH[@]}" "cd ~/$WP_ROOT && (wp litespeed-purge all >/dev/null 2>&1 || wp cache flush >/dev/null 2>&1 || true)"
