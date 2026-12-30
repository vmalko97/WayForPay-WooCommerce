#!/usr/bin/env bash
# Create the upload and the separate WordPress.org SVN assets bundle from HEAD.
set -euo pipefail
cd "$(dirname "$0")/.."
dest=${1:-"$PWD/dist"}
mkdir -p "$dest"
version=$(git show HEAD:wfp-checkout.php | awk '/^ \* Version: / {print $3}')
stable=$(git show HEAD:readme.txt | awk '/^Stable tag: / {print $3}')
[[ -n "$version" && "$version" == "$stable" ]] || { echo 'Version mismatch' >&2; exit 1; }
plugin="$dest/wfp-checkout-$version.zip"
art="$dest/wfp-checkout-$version-directory-assets.zip"
git archive --format=zip --prefix=wfp-checkout/ -o "$plugin" HEAD -- \
  '*.php' ':!tests' blocks.js admin/settings.js admin/settings.css assets languages LICENSE readme.txt
git archive --format=zip --prefix=assets/ -o "$art" HEAD:.wordpress-org
unzip -tq "$plugin"
unzip -tq "$art"
