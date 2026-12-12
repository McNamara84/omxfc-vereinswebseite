import { appendFileSync } from 'node:fs';
import { setTimeout as delay } from 'node:timers/promises';
import { pathToFileURL } from 'node:url';
import { latestWorkflowRun } from './latest-workflow-run.mjs';

const repository = process.env.GITHUB_REPOSITORY;
const sha = process.env.GITHUB_SHA;
const required = [
    'phpunit.yml', 'vitest.yml', 'playwright.yml',
    'dependency-review.yml', 'mutation.yml', 'service-image-scan.yml',
    'ci.yml',
];
const deadline = Date.now() + 200 * 60_000;
// Release tags deploy production from a revision that main already verified.
// Its push runs must exist; give freshly pushed revisions a short grace period.
const missingRunGrace = Date.now() + 10 * 60_000;
const api = async path => {
    const response = await fetch(`https://api.github.com/repos/${repository}/${path}`, {
        headers: {
            Authorization: `Bearer ${process.env.GH_TOKEN}`,
            Accept: 'application/vnd.github+json',
            'X-GitHub-Api-Version': '2026-03-10',
        },
        signal: AbortSignal.timeout(30_000),
    });
    if (!response.ok) throw new Error(`GitHub check lookup failed: HTTP ${response.status}`);
    return response.json();
};

export function selectReleaseChecks(runs) {
    if (!Array.isArray(runs)) throw new Error('Malformed release workflow response.');
    const selected = required.map(file => latestWorkflowRun(runs.filter(run => typeof run?.path === 'string'
        && run.path.split('@')[0] === `.github/workflows/${file}`)));
    const codeql = latestWorkflowRun(runs.filter(run => run?.name === 'CodeQL'));
    if (codeql) selected.push(codeql);
    return selected;
}

export function assessReleaseChecks(runs) {
    const selected = selectReleaseChecks(runs);
    const failed = selected.find(run => run?.status === 'completed' && run.conclusion !== 'success');
    if (failed) throw new Error(`Deployment blocked by ${failed.name}: ${failed.conclusion} (${failed.html_url})`);
    return {
        ready: selected.every(run => run?.status === 'completed' && run.conclusion === 'success'),
        pending: selected.filter(run => !run || run.status !== 'completed').length,
    };
}

// CodeQL runs as GitHub's managed default setup. On main it reports only
// "Analyze (<language>)" check runs, never a push workflow run, so it is
// verified through the commit's check runs. Policy: any failed analysis blocks
// both targets; production releases additionally require at least one
// completed analysis, while test deployments do not wait for CodeQL.
export function assessCodeqlChecks(checkRuns, { required: codeqlRequired }) {
    if (!Array.isArray(checkRuns)) throw new Error('Malformed CodeQL check response.');
    const analyses = checkRuns.filter(run => typeof run?.name === 'string' && run.name.startsWith('Analyze (')
        && run.app?.slug === 'github-actions');
    const failed = analyses.find(run => run.status === 'completed' && run.conclusion !== 'success');
    if (failed) throw new Error(`Deployment blocked by CodeQL ${failed.name}: ${failed.conclusion} (${failed.html_url})`);
    const pending = analyses.filter(run => run.status !== 'completed').length;
    const missing = codeqlRequired && analyses.length === 0;
    return { ready: pending === 0 && !missing, pending: pending + (missing ? 1 : 0), missing };
}

export function missingReleaseChecks(runs) {
    return selectReleaseChecks(runs).slice(0, required.length)
        .map((run, index) => run ? null : required[index]).filter(Boolean);
}

export function releaseRevisionOnMain(comparison) {
    // compare/{tag revision}...main: main must contain the tagged revision.
    return comparison?.status === 'identical' || comparison?.status === 'ahead';
}

export async function waitForReleaseChecks(mode = process.env.RELEASE_MODE || 'main') {
    if (!repository || !sha || !process.env.GH_TOKEN || !process.env.GITHUB_OUTPUT) throw new Error('Release check environment is incomplete.');
    if (mode !== 'main' && mode !== 'tag') throw new Error(`Unknown release mode: ${mode}`);

    if (mode === 'tag' && !releaseRevisionOnMain(await api(`compare/${sha}...main`))) {
        throw new Error(`Release revision ${sha} is not part of main; only verified main revisions can be released.`);
    }

    while (Date.now() < deadline) {
        if (mode === 'main') {
            const head = await api('git/ref/heads/main');
            if (head.object.sha !== sha) {
                appendFileSync(process.env.GITHUB_OUTPUT, 'deploy=false\n');
                console.log('A newer main revision supersedes this deployment.');
                return;
            }
        }
        const { workflow_runs: runs } = await api(`actions/runs?event=push&head_sha=${sha}&per_page=100`);
        const workflows = assessReleaseChecks(runs);
        const { check_runs: checkRuns } = await api(`commits/${sha}/check-runs?filter=latest&per_page=100`);
        const codeql = assessCodeqlChecks(checkRuns, { required: mode === 'tag' });
        const result = { ready: workflows.ready && codeql.ready, pending: workflows.pending + codeql.pending };
        const missing = mode === 'tag' ? [...missingReleaseChecks(runs), ...(codeql.missing ? ['CodeQL'] : [])] : [];
        if (missing.length > 0 && Date.now() > missingRunGrace) {
            throw new Error(`Release revision ${sha} has no push checks for ${missing.join(', ')}. `
                + 'Tag a revision that was pushed to main and verified there, normally the current head of main.');
        }

        if (result.ready && mode === 'tag') {
            appendFileSync(process.env.GITHUB_OUTPUT, 'deploy=true\n');
            console.log(`All release checks passed for release revision ${sha}.`);
            return;
        }
        if (result.ready) {
            const head = await api('git/ref/heads/main');
            const current = head.object.sha === sha;
            appendFileSync(process.env.GITHUB_OUTPUT, `deploy=${current}\n`);
            console.log(current ? `All release checks passed for ${sha}.` : 'A newer main revision supersedes this deployment.');
            return;
        }

        console.log(`Waiting for ${result.pending} release workflows for ${sha}.`);
        await delay(30_000);
    }

    throw new Error('Release checks did not finish within 200 minutes.');
}

if (process.argv[1] && import.meta.url === pathToFileURL(process.argv[1]).href) await waitForReleaseChecks();
