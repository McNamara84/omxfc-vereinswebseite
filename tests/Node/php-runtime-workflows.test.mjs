import test from 'node:test';
import assert from 'node:assert/strict';
import { spawnSync } from 'node:child_process';
import { readFileSync } from 'node:fs';

const workflows = [
    ['phpunit.yml', 7],
    ['playwright.yml', 1],
    ['mutation.yml', 1],
    ['tia-baseline.yml', 1],
    ['performance-benchmark.yml', 1],
    ['dependency-review.yml', 1],
    ['vitest.yml', 1],
    ['ci.yml', 1],
];

for (const [filename, expectedCount] of workflows) {
    test(`${filename} updates and verifies every PHP 8.6 runtime before dependent steps`, () => {
        const workflow = readFileSync(new URL(`../../.github/workflows/${filename}`, import.meta.url), 'utf8').replaceAll('\r\n', '\n');
        const steps = workflow.split(/(?=^ {6}- )/m);
        const setups = steps.flatMap((step, index) => /uses: shivammathur\/setup-php@/.test(step)
            && /^ {10}php-version: ['"]8\.6(?:\.\d+)?['"]$/m.test(step) ? [index] : []);

        assert.equal(setups.length, expectedCount, 'All expected PHP 8.6 setup steps must be covered');
        for (const index of setups) {
            const setup = steps[index];
            const environment = setup.match(/^ {8}env:\n((?: {10}[^\n]*\n)+)/m)?.[1] ?? '';
            assert.match(environment, /^ {10}update: ['"]true['"]$/m, 'An installed old PHP patch must be updated');
            assert.match(setup, /^ {10}php-version: ['"]8\.6['"]$/m, 'setup-php selects a release branch, not an exact patch');
            assert.doesNotMatch(setup, /^ {8}(?:if|continue-on-error):/m, 'PHP provisioning must not be optional');

            const verification = steps[index + 1] ?? '';
            assert.match(verification, /^ {8}run: php tools\/ci\/verify-php86\.php$/m, 'The actual PHP runtime must be checked immediately after setup');
            assert.doesNotMatch(verification, /^ {8}(?:if|continue-on-error):/m, 'A failed runtime check must stop dependent steps');
        }
    });
}

test('scheduled and manual runtime checks cannot cancel required push checks', () => {
    const workflow = readFileSync(new URL('../../.github/workflows/ci.yml', import.meta.url), 'utf8').replaceAll('\r\n', '\n');
    const concurrency = workflow.match(/^concurrency:\n {2}group: (.+)\n {2}cancel-in-progress: (.+)$/m);
    assert.ok(concurrency);
    assert.equal(concurrency[2], 'true');
    const groupFor = (eventName, ref) => concurrency[1].replace(/\$\{\{\s*github\.(event_name|ref)\s*\}\}/g, (_, property) => (
        property === 'event_name' ? eventName : ref
    ));
    const push = groupFor('push', 'refs/heads/main');
    assert.doesNotMatch(push, /\$\{\{/);
    for (const eventName of ['schedule', 'workflow_dispatch']) {
        assert.notEqual(push, groupFor(eventName, 'refs/heads/main'), eventName);
    }
    assert.equal(push, groupFor('push', 'refs/heads/main'));
    assert.notEqual(groupFor('workflow_dispatch', 'refs/heads/main'), groupFor('workflow_dispatch', 'refs/heads/review'));
});

function download({ failures, error, status = 100 }) {
    const result = spawnSync('bash', ['--noprofile', '--norc', '-c', `
        exec 3>&1
        calls=0
        composer() {
            echo "attempt $*" >&3
            (( ++calls ))
            if (( calls <= FAILURES )); then
                echo "$ERROR_TEXT" >&2
                return "$EXIT_STATUS"
            fi
        }
        sleep() { echo "delay $1"; }
        source .github/actions/install-composer/download.sh
    `], {
        cwd: new URL('../../', import.meta.url),
        encoding: 'utf8',
        timeout: 5000,
        env: { ...process.env, FAILURES: String(failures), ERROR_TEXT: error, EXIT_STATUS: String(status) },
    });
    if (result.error) throw result.error;
    const attempts = result.stdout.match(/^attempt .*$/gm) ?? [];
    for (const command of attempts) {
        assert.match(command, /install .*--download-only/);
        assert.match(command, /--no-scripts/);
    }
    const delays = [...result.stdout.matchAll(/^delay (\d+)/gm)].map(match => Number(match[1]));
    return { status: result.status, attempts: attempts.length, delays, stderr: result.stderr };
}

test('Composer retries only throttled downloads with staggered delays and bounded attempts', () => {
    const error = 'Failed to download phpstan/phpstan from dist (HTTP/2 429 )';
    const recovered = download({ failures: 2, error });
    assert.equal(recovered.status, 0, recovered.stderr);
    assert.equal(recovered.attempts, 3);
    assert.equal(recovered.delays.length, 2);
    assert.ok(recovered.delays[0] >= 30 && recovered.delays[0] <= 40);
    assert.ok(recovered.delays[1] >= 90 && recovered.delays[1] <= 100);

    const blocked = download({ failures: 4, error: 'HTTP/1.1 429 Too Many Requests' });
    assert.equal(blocked.status, 100);
    assert.equal(blocked.attempts, 3);
    assert.equal(blocked.delays.length, 2);
    assert.match(blocked.stderr, /Too Many Requests/);
});

test('Composer returns other failures immediately and preserves the exit code', () => {
    for (const [status, error] of [[100, 'HTTP/2 404'], [2, 'Invalid lock file'], [1, 'HTTP/2 429']]) {
        const failed = download({ failures: 1, status, error });
        assert.equal(failed.status, status);
        assert.equal(failed.attempts, 1);
        assert.deepEqual(failed.delays, []);
        assert.ok(failed.stderr.includes(error));
    }
});

test('Composer cache follows the runner path and preserves the workflow script policy', () => {
    const action = readFileSync(new URL('../../.github/actions/install-composer/action.yml', import.meta.url), 'utf8');
    assert.match(action, /composer config cache-files-dir --absolute/);
    assert.match(action, /path: \$\{\{ steps\.archives\.outputs\.path }}/);
    assert.match(action, /hashFiles\('composer\.lock'\)/);
    assert.match(action, /default: 'false'/);
    for (const [file, count] of workflows) {
        if (['dependency-review.yml', 'vitest.yml'].includes(file)) continue;
        const workflow = readFileSync(new URL('../../.github/workflows/' + file, import.meta.url), 'utf8');
        assert.equal(workflow.match(/uses: \.\/\.github\/actions\/install-composer/g)?.length, count, file);
        const scripts = ['ci.yml', 'playwright.yml', 'mutation.yml', 'performance-benchmark.yml'].includes(file);
        assert.equal(workflow.includes("run-scripts: 'true'"), scripts, file);
        assert.doesNotMatch(workflow, /~\/\.composer\/cache/);
    }
});
