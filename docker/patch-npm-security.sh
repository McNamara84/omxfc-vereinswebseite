#!/bin/sh
set -eu

# npm 12.2.3 bundles vulnerable dependencies even on current Node images.
# Replace only these packages, using reviewed exact versions and lock integrity.
script_dir=$(CDPATH='' cd -- "$(dirname -- "$0")" && pwd)
npm_root=$(npm root --global)
test "$(npm --version)" = '12.2.3'
test -f "$npm_root/npm/package.json"
patch_dir=$(mktemp -d)
trap 'rm -rf "$patch_dir"' EXIT
cp "$script_dir/npm-security/package.json" "$script_dir/npm-security/package-lock.json" "$patch_dir/"
npm ci --prefix "$patch_dir" --install-strategy=nested --ignore-scripts --no-audit --no-fund
for package_dir in "$patch_dir"/node_modules/*; do
    package=${package_dir##*/}
    test -f "$package_dir/package.json"
    test -d "$npm_root/npm/node_modules/$package"
    rm -rf "$npm_root/npm/node_modules/$package"
    cp -R "$package_dir" "$npm_root/npm/node_modules/$package"
done
cp "$script_dir/npm-security/npm-tar-compat.cjs" "$npm_root/npm/node_modules/tar/npm-compat.cjs"
node - "$npm_root/npm/node_modules" "$patch_dir/package.json" <<'JS'
const { writeFileSync } = require('node:fs');
const { join } = require('node:path');
const [bundled, manifest] = process.argv.slice(2);
for (const [name, version] of Object.entries(require(manifest).dependencies)) {
    const installed = require(join(bundled, name, 'package.json'));
    if (installed.version !== version) throw new Error(`Unexpected bundled ${name} version: ${installed.version}`);
}

// npm 12.2.3 uses the tar 7 streaming API through CommonJS.
const tarManifest = join(bundled, 'tar', 'package.json');
const tar = require(tarManifest);
tar.exports['.'].require.default = './npm-compat.cjs';
writeFileSync(tarManifest, JSON.stringify(tar, null, 2) + '\n');
JS
npm audit --prefix "$patch_dir" --audit-level=moderate
test "$(npm --version)" = '12.2.3'
