import Alpine from 'alpinejs';
import { registerSearchSelect } from '@/alpine/search-select.js';

let search;
let set;
let changes;
let submits;

const field = () => document.querySelector('[role="combobox"]');
const list = () => document.querySelector('[role="listbox"]');
const options = () => [...list().querySelectorAll('[role="option"]')];
const status = () => document.querySelector('[role="status"]').textContent.trim();
// Alpine zeichnet in Mikroaufgaben und mit Zeitgebern neu.
const flush = async () => {
    for (let round = 0; round < 3; round++) await vi.advanceTimersByTimeAsync(0);
};

async function type(text) {
    field().value = text;
    field().dispatchEvent(new Event('input', { bubbles: true }));
    await vi.advanceTimersByTimeAsync(250);
    await flush();
}
async function press(key) {
    const event = new KeyboardEvent('keydown', { key, bubbles: true, cancelable: true });
    field().dispatchEvent(event);
    await flush();
    return event;
}
async function leave() {
    document.querySelector('button').focus();
    await flush();
}

beforeAll(() => {
    window.Alpine = Alpine;
    registerSearchSelect(Alpine);
    Alpine.magic('wire', () => ({ searchOptions: (...args) => search(...args), $set: (...args) => set(...args) }));
    document.body.innerHTML = '';
    Alpine.start();
});

beforeEach(async () => {
    vi.useFakeTimers();
    search = vi.fn(async () => ({ options: ['Matthew Drax', 'Matti'], total: 2 }));
    set = vi.fn();
    changes = [];
    submits = 0;
    document.body.innerHTML = `
        <form>
            <div x-data="searchSelect({ field: 'lieblingsfigur', model: 'state.lieblingsfigur', method: 'searchOptions' })">
                <input id="lieblingsfigur" type="text" role="combobox" value="Aruula" x-ref="input" x-bind="input">
                <ul role="listbox" hidden x-bind="list">
                    <template x-for="(option, index) in options" x-bind:key="index"><li role="option" x-bind="entry" x-text="option"></li></template>
                </ul>
                <p role="status" x-text="status"></p>
            </div>
            <button type="submit">Speichern</button>
        </form>`;
    document.querySelector('form').addEventListener('change', event => changes.push(event.target.value));
    document.querySelector('form').addEventListener('submit', event => { event.preventDefault(); submits++; });
    await flush();
    field().focus();
});

afterEach(async () => {
    document.body.innerHTML = '';
    await flush();
    vi.useRealTimers();
});

describe('searchSelect', () => {
    it('waits 250 ms after the last keystroke before it searches', async () => {
        field().value = 'Mat';
        field().dispatchEvent(new Event('input', { bubbles: true }));
        await vi.advanceTimersByTimeAsync(249);
        expect(search).not.toHaveBeenCalled();
        await type('Matt');
        expect(search.mock.calls).toEqual([['lieblingsfigur', 'Matt']]);
        expect(list().hidden).toBe(false);
    });

    it('keyboard selects a hit', async () => {
        await type('mat');
        expect(field().getAttribute('aria-expanded')).toBe('true');
        expect(field().hasAttribute('aria-activedescendant')).toBe(false);

        expect((await press('ArrowDown')).defaultPrevented).toBe(true);
        await press('ArrowDown');
        expect(field().getAttribute('aria-activedescendant')).toBe(options()[1].id);
        expect(options().map(option => option.getAttribute('aria-selected'))).toEqual(['false', 'true']);
        await press('ArrowUp');
        expect(field().getAttribute('aria-activedescendant')).toBe(options()[0].id);

        expect((await press('Enter')).defaultPrevented).toBe(true);
        expect(field().value).toBe('Matthew Drax');
        expect(field().getAttribute('aria-expanded')).toBe('false');
        expect(field().hasAttribute('aria-activedescendant')).toBe(false);
        expect(list().hidden).toBe(true);
        expect(set.mock.calls).toEqual([['state.lieblingsfigur', 'Matthew Drax', false]]);
        // Ohne offene Suche schickt die Eingabetaste das Formular wie gewohnt ab.
        expect((await press('Enter')).defaultPrevented).toBe(false);
    });

    it('selects a clicked hit without leaving the field', async () => {
        await type('mat');
        const pointer = new MouseEvent('mousedown', { bubbles: true, cancelable: true });
        options()[1].dispatchEvent(pointer);
        expect(pointer.defaultPrevented).toBe(true);
        options()[1].click();
        await flush();
        expect(field().value).toBe('Matti');
        expect(set).toHaveBeenCalledWith('state.lieblingsfigur', 'Matti', false);
    });

    it('choosing a hit dispatches a bubbling change event', async () => {
        await type('mat');
        await press('ArrowDown');
        await press('Enter');
        expect(changes).toEqual(['Matthew Drax']);
    });

    it('text without a chosen hit falls back to the saved value', async () => {
        await type('mat');
        await leave();
        expect(field().value).toBe('Aruula');
        expect(list().hidden).toBe(true);
        expect(set).not.toHaveBeenCalled();
        expect(status()).toBe('„mat“ steht nicht in der Liste. Die bisherige Angabe bleibt.');
    });

    it('text equal to a hit selects it', async () => {
        await type('mat');
        await type(' matti ');
        await leave();
        expect(field().value).toBe('Matti');
        expect(set.mock.calls).toEqual([['state.lieblingsfigur', 'Matti', false]]);
    });

    it('finishes the search for a name typed right before leaving', async () => {
        field().value = 'Matti';
        field().dispatchEvent(new Event('input', { bubbles: true }));
        await leave();
        expect(search.mock.calls).toEqual([['lieblingsfigur', 'Matti']]);
        expect(field().value).toBe('Matti');
        expect(list().hidden).toBe(true);
        await vi.advanceTimersByTimeAsync(500);
        expect(search).toHaveBeenCalledTimes(1);
    });

    it('enter settles typed text instead of submitting the form', async () => {
        await type('Matti');
        expect((await press('Enter')).defaultPrevented).toBe(true);
        expect(field().value).toBe('Matti');
        expect(set).toHaveBeenCalledWith('state.lieblingsfigur', 'Matti', false);
        expect(submits).toBe(0);
    });

    describe('saving right after typing', () => {
        let answer;
        const save = () => document.querySelector('button').click();
        const enter = text => {
            field().value = text;
            field().dispatchEvent(new Event('input', { bubbles: true }));
        };
        beforeEach(() => {
            search = vi.fn(() => new Promise((resolve, reject) => { answer = { resolve, reject }; }));
            set = vi.fn(() => expect(submits).toBe(0));
        });

        it('waits for the running search and saves the new value once', async () => {
            enter('Matti');
            await leave();
            save();
            save();
            await flush();
            expect(submits).toBe(0);
            answer.resolve({ options: ['Matti'], total: 1 });
            await flush();
            expect(set.mock.calls).toEqual([['state.lieblingsfigur', 'Matti', false]]);
            expect(submits).toBe(1);
        });

        it('settles the text even if the field was never left', async () => {
            enter('Matti');
            document.querySelector('form').requestSubmit();
            answer.resolve({ options: ['Matti'], total: 1 });
            await flush();
            expect(set).toHaveBeenCalledWith('state.lieblingsfigur', 'Matti', false);
            expect(submits).toBe(1);
        });

        it('still saves the other fields if the search fails', async () => {
            enter('Matti');
            await leave();
            save();
            answer.reject(new Error('offline'));
            await flush();
            expect(submits).toBe(1);
            expect(set).not.toHaveBeenCalled();
            expect(field().value).toBe('Aruula');
            expect(status()).toBe('Die Suche ist gerade nicht erreichbar.');
        });

        it('does not hold back the form without an open search', async () => {
            save();
            expect(submits).toBe(1);
        });
    });

    it('clearing the field clears the value', async () => {
        await type('');
        expect(search).not.toHaveBeenCalled();
        await leave();
        expect(field().value).toBe('');
        expect(set.mock.calls).toEqual([['state.lieblingsfigur', '', false]]);
    });

    it('escape closes the list and keeps the value', async () => {
        await type('mat');
        expect((await press('Escape')).defaultPrevented).toBe(true);
        expect(list().hidden).toBe(true);
        expect(field().value).toBe('Aruula');
        expect(set).not.toHaveBeenCalled();
        // Eine weitere Taste gehört wieder der Seite, etwa der Tour.
        expect((await press('Escape')).defaultPrevented).toBe(false);
    });

    it('late answers of an older term are dropped', async () => {
        let answer;
        search = vi.fn(() => new Promise(resolve => { answer = resolve; }));
        await type('mat');
        const late = answer;
        await type('aru');
        answer({ options: ['Aruula'], total: 1 });
        await flush();
        late({ options: ['Matti'], total: 1 });
        await flush();
        expect(options().map(option => option.textContent)).toEqual(['Aruula']);
    });

    it('does not open the list after the field was left or cleared', async () => {
        let answer;
        search = vi.fn(() => new Promise(resolve => { answer = resolve; }));
        await type('mat');
        await type('');
        answer({ options: ['Matti'], total: 1 });
        await flush();
        expect(list().hidden).toBe(true);
        expect(status()).toBe('');
    });

    it('status text', async () => {
        search = vi.fn(async () => ({ options: Array.from({ length: 20 }, (_, index) => `Band ${index}`), total: 134 }));
        await type('band');
        expect(status()).toBe('20 von 134 Treffern. Gib mehr Buchstaben ein.');
        search = vi.fn(async () => ({ options: ['Matti'], total: 1 }));
        await type('matt');
        expect(status()).toBe('1 Treffer');
        search = vi.fn(async () => ({ options: [], total: 0 }));
        await type('xyz');
        expect(status()).toBe('Nichts gefunden.');
        expect(list().hidden).toBe(true);
        search = vi.fn(async () => { throw new Error('offline'); });
        await type('xy');
        expect(status()).toBe('Die Suche ist gerade nicht erreichbar.');
        await leave();
        expect(field().value).toBe('Aruula');
        expect(status()).toBe('Die Suche ist gerade nicht erreichbar.');
    });
});
