import { spawnSync } from 'node:child_process';
import { createPhpProcess } from './php.js';

export function createFixture(scenario, ...args) {
    const command = createPhpProcess(['tests/e2e/create-ux-workflow-fixture.php', scenario, ...args], { env: process.env });
    const result = spawnSync(command.command, command.args, {
        env: process.env, shell: command.shell, encoding: 'utf8', windowsHide: true,
    });
    if (result.error || result.status !== 0) throw new Error(result.stderr || result.error?.message || result.stdout);
    return JSON.parse(result.stdout.trim());
}
