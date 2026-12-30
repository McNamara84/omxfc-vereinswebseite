import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

const read = file => readFileSync(new URL(`../../${file}`, import.meta.url), 'utf8').replaceAll('\r\n', '\n');
const dockerfile = read('Dockerfile');

function stage(name) {
    const body = dockerfile.split(/(?=^FROM )/m).find(part => new RegExp(`^FROM \\S+ AS ${name}$`, 'm').test(part));
    assert.ok(body, `Dockerfile stage ${name} must exist`);
    return body.split('\n').filter(line => !/^\s*#/.test(line)).join('\n');
}

test('production stores the multi-gigabyte map tiles in a single image layer', () => {
    const production = stage('production');

    assert.match(production, /^COPY --chown=www-data:www-data --chmod=755 \. \.$/m, 'Ownership and mode must be set while copying');
    // A recursive pass over the application copies every tile into another layer.
    for (const [command] of production.matchAll(/\bch(?:own|mod) -R [^&\n]*/g)) {
        assert.doesNotMatch(command, /\/var\/www\/html(?:\/resources\S*)?(?=\s|$)|\s(?:\.|resources\S*)(?=\s|$)/, command);
    }
});

test('the asset stage leaves map images out but keeps the metadata Vite imports', () => {
    const copy = stage('node-builder').match(/^COPY .*?\n?.* \. \.$/m)?.[0] ?? '';
    const builder = stage('node-builder');

    for (const extension of ['webp', 'png']) {
        assert.ok(builder.includes(`--exclude=resources/maps/**/*.${extension}`), `${extension} tiles are not needed for the asset build`);
    }
    assert.doesNotMatch(builder, /--exclude=resources\/maps(?:\/\*\*)?(?:\/\*\.json)?\s/, `JSON metadata is imported by the map: ${copy}`);
});

test('the application image is scanned from the registry with the full blocking policy', () => {
    const steps = read('.github/workflows/deploy.yml').split(/(?=^ {6}- )/m);
    const scan = steps.find(step => step.includes('steps.build-and-push.outputs.digest') && /uses: anchore\/scan-action@/.test(step));

    assert.ok(scan, 'The pushed application image must be scanned');
    assert.match(scan, /^ {10}image: registry:ghcr\.io\/mcnamara84\/omxfc-vereinswebseite@\$\{\{ steps\.build-and-push\.outputs\.digest \}\}$/m);
    assert.match(scan, /^ {10}fail-build: true$/m);
    assert.match(scan, /^ {10}severity-cutoff: high$/m);
    assert.match(scan, /^ {10}only-fixed: true$/m);
    assert.doesNotMatch(scan, /^ {8}(?:if|continue-on-error):/m, 'The scan must not be optional');
});
