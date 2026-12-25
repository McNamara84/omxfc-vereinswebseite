// Run against the local Playwright database only. Never capture the staging member directory.
export async function captureViewport(page, name, target = page) {
    if (process.env.UX_CAPTURE_SCREENSHOTS !== '1') return;
    if (new URL(page.url()).hostname !== '127.0.0.1') throw new Error('Expected the local test server.');
    // Leaflet adds more tiles after the first visible one and after each resize.
    if (name === 'mapdrax') {
        await page.waitForLoadState('networkidle');
        await page.waitForFunction(() => [...document.querySelectorAll('#map .leaflet-tile, .journey-badge img')]
            .every(image => image.complete && image.naturalWidth > 0));
    }
    await page.evaluate(() => document.fonts.ready);
    await page.mouse.move(0, 0);
    await target.screenshot({
        path: `docs/UX-Screenshots/einschlag/${name}-${page.viewportSize().width}.jpg`,
        quality: 90, animations: 'disabled', scale: 'css',
    });
}
