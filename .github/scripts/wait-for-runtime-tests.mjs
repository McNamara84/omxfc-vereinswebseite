import { setTimeout as delay } from 'node:timers/promises';
import { pathToFileURL } from 'node:url';
import { latestWorkflowRun } from './latest-workflow-run.mjs';

const required = ['phpunit.yml', 'vitest.yml', 'playwright.yml'];
const events = ['push', 'pull_request', 'merge_group'];
const retryDelays = [5_000, 15_000, 30_000];

function retryDelayMs(response, attempt, now) {
    const backoff = retryDelays[attempt];
    if (backoff === undefined || ![500, 502, 503, 504].includes(response.status)) return null;
    const after = response.headers?.get('retry-after');
    if (!after) return backoff;
    const requested = /^\d+$/.test(after) ? Number(after) * 1000 : Date.parse(after) - now;
    return Math.max(backoff, requested || 0);
}

// PR API head_sha can differ from github.sha (the tested merge commit).
// The explicit run title records the latter, including changes to the PR base.
export async function waitForRuntimeTests({
    repository, sha, runId, event, token,
    fetchRun = globalThis.fetch, now = Date.now, sleep = delay,
    timeoutMs = 110 * 60_000,
}) {
    if (!/^[\w.-]+\/[\w.-]+$/.test(repository ?? '') || !/^[a-f0-9]{40}$/.test(sha ?? '')
        || !Number.isSafeInteger(runId) || runId <= 0 || !events.includes(event) || !token) {
        throw new Error('Incomplete PHP runtime test lookup environment.');
    }
    const deadline = now() + timeoutMs;
    const api = async path => {
        for (let attempt = 0; ; attempt++) {
            const remaining = deadline - now();
            if (remaining <= 0) throw new Error('Required tests for this PHP runtime revision did not finish within 110 minutes.');
            const response = await fetchRun(`https://api.github.com/repos/${repository}/actions/${path}`, {
                headers: {
                    Authorization: `Bearer ${token}`,
                    Accept: 'application/vnd.github+json',
                    'X-GitHub-Api-Version': '2026-03-10',
                },
                signal: AbortSignal.timeout(Math.min(30_000, remaining)),
            });
            if (response.ok) return response.json();

            await response.body?.cancel();
            const wait = retryDelayMs(response, attempt, now());
            if (wait === null || now() + wait >= deadline) {
                throw new Error(`PHP runtime test lookup failed: HTTP ${response.status}`);
            }
            console.warn(`GitHub Actions returned HTTP ${response.status}. Retrying the lookup in ${wait} ms.`);
            await sleep(wait);
        }
    };
    const ownRun = await api(`runs/${runId}`);
    if (ownRun?.id !== runId || ownRun.event !== event || !/^[a-f0-9]{40}$/.test(ownRun.head_sha ?? '')) {
        throw new Error('Malformed PHP runtime workflow metadata.');
    }
    while (true) {
        const data = await api(`runs?event=${event}&head_sha=${ownRun.head_sha}&per_page=100`);
        if (!Array.isArray(data?.workflow_runs)) throw new Error('Malformed PHP runtime test response.');
        const matching = data.workflow_runs.filter(run => run?.head_sha === ownRun.head_sha
            && run.event === event && typeof run.display_title === 'string' && run.display_title.endsWith(` @ ${sha}`));
        const selected = required.map(file => {
            const runs = matching.filter(run => typeof run.path === 'string' && run.path.split('@')[0] === `.github/workflows/${file}`);
            return latestWorkflowRun(runs, 'test');
        });
        const failed = selected.find(run => run?.status === 'completed' && run.conclusion !== 'success');
        if (failed) throw new Error(`PHP runtime approval blocked by ${failed.path}: ${failed.conclusion}`);
        if (selected.every(run => run?.status === 'completed' && run.conclusion === 'success')) {
            console.log(`PHP, JavaScript and browser tests passed for ${sha}.`);
            return;
        }
        await sleep(Math.min(30_000, Math.max(0, deadline - now())));
    }
}

if (process.argv[1] && import.meta.url === pathToFileURL(process.argv[1]).href) {
    try {
        await waitForRuntimeTests({
            repository: process.env.GITHUB_REPOSITORY,
            sha: process.env.GITHUB_SHA,
            runId: Number(process.env.GITHUB_RUN_ID),
            event: process.env.GITHUB_EVENT_NAME,
            token: process.env.GH_TOKEN,
        });
    } catch (error) {
        console.error(error.message);
        process.exitCode = 1;
    }
}
