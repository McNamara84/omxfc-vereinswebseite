import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { assessCodeqlChecks, assessReleaseChecks, missingReleaseChecks, releaseRevisionOnMain } from '../../.github/scripts/wait-for-release-checks.mjs';

const workflows = ['phpunit.yml', 'vitest.yml', 'playwright.yml', 'dependency-review.yml', 'mutation.yml', 'service-image-scan.yml', 'ci.yml'];
const successfulRuns = () => workflows.map((file, index) => ({
    id: 100 + index, run_attempt: 1,
    created_at: '2026-11-21T08:00:00Z', run_started_at: '2026-11-21T08:00:00Z',
    path: `.github/workflows/${file}`, name: file, status: 'completed', conclusion: 'success',
}));

test('merge queues retain every release check after removing the duplicate compatibility test run', () => {
    for (const filename of workflows) {
        const workflow = readFileSync(new URL(`../../.github/workflows/${filename}`, import.meta.url), 'utf8');
        assert.match(workflow, /^  merge_group:/m, filename);
    }
});

test('release waits for every required workflow, including missing or running checks', () => {
    assert.deepEqual(assessReleaseChecks([]), { ready: false, pending: 7 });
    const runs = successfulRuns();
    runs[0].status = 'in_progress';
    assert.deepEqual(assessReleaseChecks(runs), { ready: false, pending: 1 });
    assert.deepEqual(assessReleaseChecks(successfulRuns()), { ready: true, pending: 0 });
});

test('CI verification must complete successfully before deployment', () => {
    const runs = successfulRuns();
    assert.equal(assessReleaseChecks(runs.filter(run => run.path !== '.github/workflows/ci.yml')).ready, false);
    const ci = runs.find(run => run.path === '.github/workflows/ci.yml');
    for (const conclusion of ['failure', 'cancelled', 'skipped', 'timed_out', 'neutral', null]) {
        ci.conclusion = conclusion;
        assert.throws(() => assessReleaseChecks(runs), /Deployment blocked by ci/);
    }
});

test('GitHub API workflow path references retain every required release gate', () => {
    const runs = successfulRuns().map(run => ({ ...run, path: `${run.path}@main` }));
    assert.deepEqual(assessReleaseChecks(runs), { ready: true, pending: 0 });
    runs[0].conclusion = 'failure';
    assert.throws(() => assessReleaseChecks(runs), /Deployment blocked by phpunit/);
});

test('failed, cancelled, skipped and timed out release checks cannot deploy', () => {
    for (const conclusion of ['failure', 'cancelled', 'skipped', 'timed_out', 'neutral', null]) {
        const runs = successfulRuns();
        runs[4].conclusion = conclusion;
        assert.throws(() => assessReleaseChecks(runs), /Deployment blocked by mutation/);
    }
});

test('latest attempt is authoritative and managed CodeQL failures block deployment', () => {
    const runs = successfulRuns();
    const retry = { ...runs[0], status: 'in_progress', conclusion: null };
    assert.equal(assessReleaseChecks([retry, ...runs]).ready, false);
    assert.throws(() => assessReleaseChecks([...runs, {
        ...runs[0], id: 200, path: '.github/workflows/codeql.yml',
        name: 'CodeQL', status: 'completed', conclusion: 'failure',
    }]), /Deployment blocked by CodeQL/);
});

for (const status of ['queued', 'in_progress', 'completed']) {
    test(`deployment considers an older run rerun after a newer success while ${status}`, () => {
        const runs = successfulRuns();
        const retry = {
            ...runs[0], id: 50, run_attempt: 2,
            created_at: '2026-11-21T07:00:00Z', run_started_at: '2026-11-21T09:00:00Z',
            status, conclusion: status === 'completed' ? 'failure' : null,
        };
        if (status === 'completed') assert.throws(() => assessReleaseChecks([...runs, retry]), /Deployment blocked by phpunit/);
        else assert.deepEqual(assessReleaseChecks([...runs, retry]), { ready: false, pending: 1 });
    });
}

test('deployment accepts a successful latest attempt independently of API order and run ID', () => {
    const runs = successfulRuns();
    const retry = {
        ...runs[0], id: 50, run_attempt: 2,
        created_at: '2026-11-21T07:00:00Z', run_started_at: '2026-11-21T09:00:00Z',
    };
    runs[0].conclusion = 'failure';
    for (const candidates of [[...runs, retry], [retry, ...runs]]) {
        assert.deepEqual(assessReleaseChecks(candidates), { ready: true, pending: 0 });
    }
});

test('release tags report push checks that never ran for the tagged revision', () => {
    assert.deepEqual(missingReleaseChecks(successfulRuns()), []);
    assert.deepEqual(missingReleaseChecks([]), workflows);
    const runs = successfulRuns().filter(run => run.path !== '.github/workflows/mutation.yml');
    assert.deepEqual(missingReleaseChecks(runs), ['mutation.yml']);
    runs[0].status = 'in_progress';
    assert.deepEqual(missingReleaseChecks(runs), ['mutation.yml']);
});

test('only revisions contained in main can be released to production', () => {
    assert.equal(releaseRevisionOnMain({ status: 'identical' }), true);
    assert.equal(releaseRevisionOnMain({ status: 'ahead' }), true);
    for (const status of ['behind', 'diverged', undefined]) {
        assert.equal(releaseRevisionOnMain({ status }), false);
    }
    assert.equal(releaseRevisionOnMain(null), false);
});

test('deployment workflow sends main to the test instance and published releases to production', () => {
    const workflow = readFileSync(new URL('../../.github/workflows/deploy.yml', import.meta.url), 'utf8').replaceAll('\r\n', '\n');
    assert.match(workflow, /^on:\n  push:\n    branches: \[ main \]\n  release:\n    types: \[ published \]\n/m);
    assert.match(workflow, /if: github\.event_name != 'release' \|\| !github\.event\.release\.prerelease/);
    assert.match(workflow, /group: \$\{\{ github\.event_name == 'release' && 'production-deployment' \|\| 'test-deployment' \}\}/);
    const target = workflow.split('- name: Select deployment target')[1].split('- name: Require successful checks')[0];
    const [production, testInstance] = target.split('          else');
    assert.match(production, /stack-dir=\/opt\/stacks\/omxfc'/);
    assert.match(production, /release-mode=tag/);
    assert.match(testInstance, /stack-dir=\/opt\/stacks\/omxfc-test'/);
    assert.match(testInstance, /public-host=test\.maddrax-fanclub\.de/);
    assert.match(testInstance, /release-mode=main/);
    assert.doesNotMatch(workflow, /maddrax-app|maddrax-nginx/);
});

const releaseSha = 'f'.repeat(40);
const codeqlChecks = () => ['actions', 'javascript-typescript'].map(language => ({
    name: `Analyze (${language})`, app: { slug: 'github-actions' }, status: 'completed', conclusion: 'success',
    html_url: `https://example.test/${language}`,
}));
async function runTagRelease(comparisonStatus, checkRuns = codeqlChecks(), mode = 'tag') {
    const { mkdtempSync, readFileSync: read, rmSync, writeFileSync } = await import('node:fs');
    const { tmpdir } = await import('node:os');
    const path = await import('node:path');
    const directory = mkdtempSync(path.join(tmpdir(), 'omxfc-release-'));
    const output = path.join(directory, 'github-output');
    writeFileSync(output, '');
    const saved = { fetch: globalThis.fetch, env: { ...process.env } };
    const requested = [];
    Object.assign(process.env, {
        GITHUB_REPOSITORY: 'McNamara84/omxfc-vereinswebseite', GITHUB_SHA: releaseSha,
        GH_TOKEN: 'fixture-token', GITHUB_OUTPUT: output,
    });
    globalThis.fetch = async url => {
        const route = String(url).replace('https://api.github.com/repos/McNamara84/omxfc-vereinswebseite/', '');
        requested.push(route);
        const body = route === `compare/${releaseSha}...main` ? { status: comparisonStatus }
            : route.startsWith('actions/runs?') ? { workflow_runs: successfulRuns() }
            : route.startsWith(`commits/${releaseSha}/check-runs?`) ? { check_runs: checkRuns }
            : route === 'git/ref/heads/main' ? { object: { sha: releaseSha } }
            : null;
        return body ? new Response(JSON.stringify(body)) : new Response('{}', { status: 404 });
    };
    try {
        // A fresh module instance reads the fixture environment at import time.
        const { waitForReleaseChecks } = await import(`../../.github/scripts/wait-for-release-checks.mjs?${mode}-${comparisonStatus}-${checkRuns.length}-${checkRuns[0]?.conclusion}`);
        const result = await waitForReleaseChecks(mode).then(() => null, error => error);
        return { error: result, output: read(output, 'utf8'), requested };
    } finally {
        globalThis.fetch = saved.fetch;
        process.env = saved.env;
        rmSync(directory, { recursive: true });
    }
}

test('production release rejects a revision outside main before reading checks', async () => {
    for (const status of ['diverged', 'behind']) {
        const { error, output, requested } = await runTagRelease(status);
        assert.match(error?.message ?? '', /is not part of main/);
        assert.equal(output, '');
        assert.deepEqual(requested, [`compare/${releaseSha}...main`]);
    }
});

test('production release deploys a verified revision contained in main without a head check', async () => {
    for (const status of ['identical', 'ahead']) {
        const { error, output, requested } = await runTagRelease(status);
        assert.equal(error, null);
        assert.equal(output, 'deploy=true\n');
        assert.equal(requested[0], `compare/${releaseSha}...main`);
        assert.ok(!requested.includes('git/ref/heads/main'));
    }
});

test('CodeQL analyses are an explicit gate: failures always block, releases require an analysis', () => {
    assert.deepEqual(assessCodeqlChecks(codeqlChecks(), { required: true }), { ready: true, pending: 0, missing: false });
    assert.deepEqual(assessCodeqlChecks([], { required: true }), { ready: false, pending: 1, missing: true });
    assert.deepEqual(assessCodeqlChecks([], { required: false }), { ready: true, pending: 0, missing: false });
    const running = codeqlChecks();
    running[1].status = 'in_progress';
    assert.deepEqual(assessCodeqlChecks(running, { required: false }), { ready: false, pending: 1, missing: false });
    for (const conclusion of ['failure', 'cancelled', 'skipped', 'neutral', null]) {
        const checks = codeqlChecks();
        checks[0].conclusion = conclusion;
        for (const required of [true, false]) {
            assert.throws(() => assessCodeqlChecks(checks, { required }), /Deployment blocked by CodeQL Analyze \(actions\)/);
        }
    }
    const foreign = [{ ...codeqlChecks()[0], app: { slug: 'other-app' } }, { ...codeqlChecks()[0], name: 'PHP Static Analysis' }];
    assert.equal(assessCodeqlChecks(foreign, { required: true }).missing, true);
});

test('a production release with a failed CodeQL analysis is not deployed', async () => {
    const checks = codeqlChecks();
    checks[1].conclusion = 'failure';
    const { error, output } = await runTagRelease('identical', checks);
    assert.match(error?.message ?? '', /blocked by CodeQL Analyze \(javascript-typescript\)/);
    assert.equal(output, '');
});

test('test deployments do not wait for a missing CodeQL analysis', async () => {
    const { error, output } = await runTagRelease('identical', [], 'main');
    assert.equal(error, null);
    assert.equal(output, 'deploy=true\n');
});

test('mutable image tags move only to a digest that passed the gates and was deployed', () => {
    const workflow = readFileSync(new URL('../../.github/workflows/deploy.yml', import.meta.url), 'utf8').replaceAll('\r\n', '\n');
    const [build, deploy] = workflow.split('\n  deploy:\n');
    assert.doesNotMatch(build, /omxfc-vereinswebseite:(latest|test)\b|'latest' \|\| 'test'/);
    assert.match(build, /tags: ghcr\.io\/mcnamara84\/omxfc-vereinswebseite:\$\{\{ github\.sha \}\}\n/);
    const steps = deploy.split('\n      - ');
    const index = name => steps.findIndex(step => step.startsWith(`name: ${name}`));
    const checks = index('Require successful checks'), ssh = index('Deploy via SSH'), promote = index('Promote the deployed image');
    assert.ok(checks >= 0 && ssh > checks && promote > ssh);
    assert.match(steps[promote], /if: steps\.checks\.outputs\.deploy == 'true'/);
    assert.match(steps[promote], /APP_IMAGE: \$\{\{ needs\.build\.outputs\.app-image \}\}/);
    assert.match(steps[promote], /docker buildx imagetools create --tag "\$MUTABLE_TAG" "\$APP_IMAGE"/);
});
