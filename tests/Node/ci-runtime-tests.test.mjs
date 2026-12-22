import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { waitForRuntimeTests } from '../../.github/scripts/wait-for-runtime-tests.mjs';

const sha = 'a'.repeat(40);
const headSha = 'b'.repeat(40);
const files = ['phpunit.yml', 'vitest.yml', 'playwright.yml'];
const successfulRuns = () => files.map((file, index) => ({
    id: 100 + index, head_sha: headSha, event: 'pull_request',
    path: `.github/workflows/${file}`, display_title: `Test workflow @ ${sha}`,
    run_attempt: 1, created_at: '2026-11-21T08:00:00Z', run_started_at: '2026-11-21T08:00:00Z',
    status: 'completed', conclusion: 'success',
}));
const options = (runs = successfulRuns(), changes = {}) => ({
    repository: 'owner/repository', sha, runId: 42, event: 'pull_request', token: 'fixture-token',
    fetchRun: async endpoint => ({
        ok: true,
        json: async () => endpoint.endsWith('/42')
            ? { id: 42, head_sha: headSha, event: 'pull_request' } : { workflow_runs: runs },
    }),
    ...changes,
});

test('the gate uses the API event and head SHA while requiring the actual tested PR merge SHA', async () => {
    let calls = 0;
    const fixture = options();
    await waitForRuntimeTests({ ...fixture, fetchRun: async (endpoint, request) => {
        assert.equal(request.headers.Authorization, 'Bearer fixture-token');
        assert.ok(request.signal instanceof AbortSignal);
        const url = new URL(endpoint);
        assert.equal(url.origin, 'https://api.github.com');
        if (calls++ === 0) assert.equal(url.pathname, '/repos/owner/repository/actions/runs/42');
        else {
            assert.equal(url.searchParams.get('head_sha'), headSha);
            assert.equal(url.searchParams.get('event'), 'pull_request');
        }
        return fixture.fetchRun(endpoint);
    } });
    assert.equal(calls, 2);
});

test('producer workflows attest their tested revision and retain nightly and manual checks', () => {
    for (const file of files) {
        const workflow = readFileSync(new URL(`../../.github/workflows/${file}`, import.meta.url), 'utf8');
        assert.match(workflow, /^run-name: '\$\{\{ github\.workflow \}\} @ \$\{\{ github\.sha \}\}'$/m, file);
        assert.match(workflow, /^  workflow_dispatch:/m, file);
        assert.match(workflow, /^  schedule:/m, file);
    }
});

test('old merge results, other events, revisions and workflow paths cannot approve the runtime', async () => {
    const unrelated = successfulRuns().flatMap(run => [
        { ...run, display_title: `Test workflow @ ${'c'.repeat(40)}` },
        { ...run, head_sha: 'c'.repeat(40) },
        { ...run, event: 'push' },
        { ...run, path: '.github/workflows/other.yml' },
        { ...run, display_title: undefined },
    ]);
    let clock = 0;
    await assert.rejects(waitForRuntimeTests(options(unrelated, {
        now: () => clock, timeoutMs: 1, sleep: async ms => { clock += ms; },
    })), /Required tests for this PHP runtime revision/);
});

test('missing, queued and running workflows are awaited without repeating their tests', async () => {
    let clock = 0;
    const states = [[], successfulRuns().map(run => ({ ...run, status: 'queued' })),
        successfulRuns().map(run => ({ ...run, status: 'in_progress' })), successfulRuns()];
    const fixture = options();
    await waitForRuntimeTests(options([], {
        now: () => clock, sleep: async ms => { clock += ms; },
        fetchRun: async endpoint => endpoint.endsWith('/42') ? fixture.fetchRun(endpoint)
            : { ok: true, json: async () => ({ workflow_runs: states.shift() }) },
    }));
    assert.equal(clock, 90_000);
    assert.equal(states.length, 0);
});

for (const conclusion of ['failure', 'cancelled', 'timed_out', 'skipped', 'neutral', null]) {
    test(`a ${conclusion} test workflow blocks approval even with an older successful run`, async () => {
        const runs = successfulRuns();
        await assert.rejects(waitForRuntimeTests(options([
            ...runs, { ...runs[0], id: 200, conclusion },
        ])), /PHP runtime approval blocked by/);
    });
}

test('a pending newer run cannot be hidden by an older success or another tested merge SHA', async () => {
    const runs = successfulRuns();
    let clock = 0;
    await assert.rejects(waitForRuntimeTests(options([
        ...runs, { ...runs[0], id: 200, status: 'in_progress', conclusion: null },
        { ...runs[0], id: 300, display_title: `Test workflow @ ${'c'.repeat(40)}` },
    ], { now: () => clock, timeoutMs: 1, sleep: async ms => { clock += ms; } })), /Required tests/);
});

for (const status of ['queued', 'in_progress', 'completed']) {
    test(`an older run rerun after a newer success blocks runtime approval while ${status}`, async () => {
        const runs = successfulRuns();
        let clock = 0;
        await assert.rejects(waitForRuntimeTests(options([
            ...runs, {
                ...runs[0], id: 50, run_attempt: 2,
                created_at: '2026-11-21T07:00:00Z', run_started_at: '2026-11-21T09:00:00Z',
                status, conclusion: status === 'completed' ? 'failure' : null,
            },
        ], { now: () => clock, timeoutMs: 1, sleep: async ms => { clock += ms; } })),
        status === 'completed' ? /PHP runtime approval blocked by/ : /Required tests/);
    });
}

test('a successful later attempt of an older run supersedes a newer-ID failure', async () => {
    const runs = successfulRuns();
    await waitForRuntimeTests(options([
        ...runs.map(run => ({ ...run, conclusion: 'failure' })),
        ...runs.map(run => ({
            ...run, id: run.id - 50, run_attempt: 2,
            created_at: '2026-11-21T07:00:00Z', run_started_at: '2026-11-21T09:00:00Z',
        })),
    ]));
});

test('missing or invalid attempt timing cannot approve a runtime', async () => {
    for (const changes of [
        { run_started_at: undefined }, { run_started_at: 'invalid' },
        { run_started_at: '2026-02-30T09:00:00Z' }, { created_at: null },
        { run_started_at: '2026-11-21T07:00:00Z' }, { run_attempt: 0 },
    ]) {
        const runs = successfulRuns();
        await assert.rejects(waitForRuntimeTests(options([
            ...runs, { ...runs[0], id: 50, ...changes },
        ])), /Invalid test workflow attempt timing/);
    }
});

test('API path references are accepted but malformed run IDs and metadata fail closed', async () => {
    await waitForRuntimeTests(options(successfulRuns().map(run => ({ ...run, path: `${run.path}@main` }))));
    for (const id of [0, -1, 1.5, '123', Number.MAX_SAFE_INTEGER + 1]) {
        const runs = successfulRuns();
        await assert.rejects(waitForRuntimeTests(options([...runs, { ...runs[0], id }])), /Invalid test workflow run ID/);
    }
    for (const data of [null, {}, { id: 42, event: 'push', head_sha: headSha }, { id: 42, event: 'pull_request', head_sha: 'invalid' }]) {
        await assert.rejects(waitForRuntimeTests(options([], {
            fetchRun: async () => ({ ok: true, json: async () => data }),
        })), /Malformed PHP runtime workflow metadata/);
    }
    const fixture = options();
    for (const data of [null, {}, { workflow_runs: null }]) {
        await assert.rejects(waitForRuntimeTests(options([], {
            fetchRun: async endpoint => endpoint.endsWith('/42') ? fixture.fetchRun(endpoint)
                : { ok: true, json: async () => data },
        })), /Malformed PHP runtime test response/);
    }
});

test('a temporary GitHub outage retries the same lookup with a fresh timeout for each request', async () => {
    const fixture = options();
    const requests = [];
    const sleeps = [];
    const statuses = [502, 200, 503, 504, 200];
    await waitForRuntimeTests(options([], {
        sleep: async ms => sleeps.push(ms),
        fetchRun: async (url, { signal }) => {
            requests.push({ url, signal });
            const status = statuses.shift();
            return status === 200 ? fixture.fetchRun(url) : new Response(null, { status });
        },
    }));
    assert.deepEqual(sleeps, [5_000, 5_000, 15_000]);
    assert.equal(requests.length, 5);
    assert.equal(new Set(requests.map(request => request.signal)).size, 5);
    assert.equal(requests[0].url, requests[1].url);
    assert.notEqual(requests[1].url, requests[2].url);
    assert.equal(requests[2].url, requests[3].url);
    assert.equal(requests[3].url, requests[4].url);
});

test('a failed workflow still blocks approval after a 503 with Retry-After', async () => {
    const fixture = options(successfulRuns().map(run => ({ ...run, conclusion: 'failure' })));
    let outage = true;
    const sleeps = [];
    await assert.rejects(waitForRuntimeTests(options([], {
        sleep: async ms => sleeps.push(ms),
        fetchRun: async url => {
            if (url.endsWith('/42') || !outage) return fixture.fetchRun(url);
            outage = false;
            return new Response(null, { status: 503, headers: { 'Retry-After': '20' } });
        },
    })), /PHP runtime approval blocked by/);
    assert.deepEqual(sleeps, [20_000]);
});

test('persistent GitHub errors exhaust the retry budget and cannot approve a runtime', async () => {
    const sleeps = [];
    await assert.rejects(waitForRuntimeTests(options([], {
        sleep: async ms => sleeps.push(ms),
        fetchRun: async () => new Response(null, { status: 500 }),
    })), /HTTP 500/);
    assert.deepEqual(sleeps, [5_000, 15_000, 30_000]);
});

test('Retry-After accepts an HTTP date and cannot shorten the local backoff', async () => {
    const fixture = options();
    const start = Date.UTC(2026, 11, 22, 16, 40);
    let clock = start;
    const after = [new Date(start + 20_000).toUTCString(), '1', 'invalid'];
    const sleeps = [];
    await waitForRuntimeTests(options([], {
        now: () => clock, sleep: async ms => { clock += ms; sleeps.push(ms); },
        fetchRun: async url => after.length
            ? new Response(null, { status: 503, headers: { 'Retry-After': after.shift() } })
            : fixture.fetchRun(url),
    }));
    assert.deepEqual(sleeps, [20_000, 15_000, 30_000]);
});

test('retry delays for metadata and workflow results share the original deadline', async () => {
    const fixture = options();
    let clock = 0;
    const statuses = [503, 200, 503];
    await assert.rejects(waitForRuntimeTests(options([], {
        now: () => clock, timeoutMs: 9_000, sleep: async ms => { clock += ms; },
        fetchRun: async url => {
            const status = statuses.shift();
            return status === 200 ? fixture.fetchRun(url) : new Response(null, { status });
        },
    })), /HTTP 503/);
    assert.equal(clock, 5_000);
    assert.equal(statuses.length, 0);
});

test('permanent HTTP errors and missing configuration cannot approve a runtime', async () => {
    for (const status of [401, 403, 404]) {
        await assert.rejects(waitForRuntimeTests(options([], {
            sleep: async () => assert.fail('Permanent errors must not be retried'),
            fetchRun: async () => ({ ok: false, status }),
        })), new RegExp(`HTTP ${status}`));
    }
    for (const changes of [{ token: '' }, { sha: '' }, { runId: 0 }, { event: 'workflow_dispatch' }, { repository: 'owner/repository?other=repo' }]) {
        await assert.rejects(waitForRuntimeTests(options([], {
            ...changes, fetchRun: async () => assert.fail('Invalid configuration must not query GitHub'),
        })), /Incomplete PHP runtime test lookup environment/);
    }
});
