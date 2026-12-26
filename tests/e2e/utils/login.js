import { createHmac } from 'node:crypto';

// RFC 6238 test key, used exclusively by the Playwright SQLite fixtures.
function fixtureCode() {
    const counter = Buffer.alloc(8);
    counter.writeBigUInt64BE(BigInt(Math.floor(Date.now() / 30_000)));
    const digest = createHmac('sha1', '12345678901234567890').update(counter).digest();
    const value = digest.readUInt32BE(digest.at(-1) & 15) & 0x7fff_ffff;
    return String(value % 1_000_000).padStart(6, '0');
}

export async function login(page, email, password = 'password') {
    await page.goto('/login');
    await page.getByTestId('login-email').fill(email);
    await page.getByTestId('login-password').fill(password);
    await page.getByTestId('login-submit').click();
    await page.waitForURL(url => !url.pathname.endsWith('/login'), { waitUntil: 'domcontentloaded' });
    if (new URL(page.url()).pathname === '/two-factor-challenge') {
        await page.getByTestId('two-factor-code').fill(fixtureCode());
        await page.getByTestId('two-factor-submit').click();
        await page.waitForURL(url => url.pathname !== '/two-factor-challenge');
    }
}
