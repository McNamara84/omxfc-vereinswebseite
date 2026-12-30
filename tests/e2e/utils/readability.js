import AxeBuilder from '@axe-core/playwright';
import { expect } from '../test-support.js';

// Decorative pseudo elements make axe rate text as "incomplete" instead of measuring it.
export async function expectReadableText(page, selector) {
    const { violations, incomplete, passes } = await new AxeBuilder({ page })
        .options({ checks: { 'color-contrast': { options: { ignorePseudo: true } } } })
        .withRules(['color-contrast']).include(selector).analyze();
    const unreadable = [...violations, ...incomplete].flatMap(({ nodes }) => nodes)
        .map(({ html, any }) => `${html} ${JSON.stringify(any[0]?.data)}`);

    expect(unreadable).toEqual([]);
    expect(passes.flatMap(({ nodes }) => nodes)).not.toHaveLength(0);
}

/**
 * axe ignores icons. This compares the painted pixels of an img or svg: The most common colour is
 * the background, the result is the highest WCAG contrast of any other pixel. Pass the icon itself,
 * because a surrounding button also contains the edge of its own background.
 */
export async function iconContrast(icon) {
    const screenshot = (await icon.screenshot()).toString('base64');

    return icon.evaluate(async (_, base64) => {
        const bytes = Uint8Array.from(atob(base64), character => character.charCodeAt(0));
        const bitmap = await createImageBitmap(new Blob([bytes], { type: 'image/png' }));
        const canvas = new OffscreenCanvas(bitmap.width, bitmap.height);
        const context = canvas.getContext('2d');
        context.drawImage(bitmap, 0, 0);
        const { data } = context.getImageData(0, 0, bitmap.width, bitmap.height);

        const colours = new Map();
        for (let index = 0; index < data.length; index += 4) {
            const colour = data.slice(index, index + 3).join();
            colours.set(colour, (colours.get(colour) ?? 0) + 1);
        }
        const luminance = colour => {
            const [red, green, blue] = colour.split(',').map(channel => {
                const value = channel / 255;

                return value <= 0.04045 ? value / 12.92 : ((value + 0.055) / 1.055) ** 2.4;
            });

            return 0.2126 * red + 0.7152 * green + 0.0722 * blue;
        };
        const [background] = [...colours].reduce((most, colour) => colour[1] > most[1] ? colour : most);
        const base = luminance(background);

        return Math.max(...[...colours.keys()].map(colour => {
            const value = luminance(colour);

            return (Math.max(value, base) + 0.05) / (Math.min(value, base) + 0.05);
        }));
    }, screenshot);
}
