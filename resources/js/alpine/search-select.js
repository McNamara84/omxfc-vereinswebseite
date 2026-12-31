const searchDelay = 250;

const same = (a, b) => a.localeCompare(b, 'de', { sensitivity: 'accent' }) === 0;

// Auswahlfeld für lange Listen: Der Server liefert nur die Treffer zum getippten Text.
export function registerSearchSelect(Alpine) {
    Alpine.data('searchSelect', ({ field, model, method }) => {
        let timer;
        let request = 0;
        let searched = null; // Text, zu dem die Treffer gehören
        let settling = null;
        let form;
        let holdSubmit;

        return {
            selected: '',
            options: [],
            open: false,
            active: -1,
            status: '',

            init() {
                this.selected = this.text();
                // Wer tippt und gleich speichert, soll den neuen Wert speichern und nicht den alten.
                holdSubmit = async event => {
                    if (!settling && this.text() === this.selected) return;
                    event.preventDefault();
                    event.stopImmediatePropagation();
                    if (holdSubmit.waiting) return;
                    holdSubmit.waiting = true;
                    await (settling ?? this.finish());
                    holdSubmit.waiting = false;
                    form.requestSubmit();
                };
                form = this.$refs.input.form;
                form?.addEventListener('submit', holdSubmit, true);
            },
            destroy() {
                form?.removeEventListener('submit', holdSubmit, true);
                this.forget();
            },

            text() {
                return this.$refs.input.value.trim();
            },
            forget() {
                clearTimeout(timer);
                request++;
                searched = null;
                this.options = [];
                this.open = false;
                this.active = -1;
                this.status = '';
            },
            async search() {
                this.forget();
                const current = request;
                const text = this.text();
                if (!text) return;
                let found;
                try {
                    found = await this.$wire[method](field, text);
                } catch {
                    if (current === request) this.status = 'Die Suche ist gerade nicht erreichbar.';
                    return;
                }
                if (current !== request) return;
                const { options, total } = found;
                searched = text;
                this.options = options;
                this.open = options.length > 0 && document.activeElement === this.$refs.input;
                this.status = total > options.length
                    ? `${options.length} von ${total} Treffern. Gib mehr Buchstaben ein.`
                    : total ? `${total} Treffer` : 'Nichts gefunden.';
            },
            select(value) {
                value = value.trim();
                this.forget();
                this.$refs.input.value = value;
                if (value === this.selected) return;
                this.selected = value;
                this.$wire.$set(model, value, false);
                // Die Profil-Tour erkennt daran ungespeicherte Änderungen.
                this.$refs.input.dispatchEvent(new Event('change', { bubbles: true }));
            },
            // Nur Werte aus der Liste gelten. Anderer Text weicht der bisherigen Angabe.
            async settle() {
                const text = this.text();
                if (!text || text === this.selected) return this.select(text);
                if (searched !== text) {
                    await this.search();
                    if (this.text() !== text) return;
                }
                const failed = searched !== text && this.status;
                const hit = this.options.find(option => same(option, text));
                this.select(hit ?? this.selected);
                if (!hit) {
                    this.status = failed || `„${text}“ steht nicht in der Liste.${this.selected && ' Die bisherige Angabe bleibt.'}`;
                }
            },
            finish() {
                const run = this.settle().finally(() => {
                    if (settling === run) settling = null;
                });
                settling = run;
                return run;
            },
            move(step) {
                if (!this.options.length) return this.search();
                const count = this.options.length;
                this.open = true;
                this.active = this.active < 0 && step < 0 ? count - 1 : (this.active + step + count) % count;
                this.$nextTick(() => document.getElementById(this.optionId(this.active))?.scrollIntoView?.({ block: 'nearest' }));
            },
            optionId(index) {
                return `${field}-option-${index}`;
            },

            input: {
                ':aria-expanded'() {
                    return String(this.open);
                },
                ':aria-activedescendant'() {
                    return this.open && this.active >= 0 ? this.optionId(this.active) : false;
                },
                '@focus'() {
                    this.$refs.input.select();
                },
                '@input'() {
                    this.forget();
                    timer = setTimeout(() => this.search(), searchDelay);
                },
                '@blur'() {
                    this.open = false;
                    this.finish();
                },
                '@keydown.down.prevent'() {
                    this.move(1);
                },
                '@keydown.up.prevent'() {
                    this.move(-1);
                },
                '@keydown.enter'(event) {
                    if (this.open && this.active >= 0) this.select(this.options[this.active]);
                    else if (this.text() !== this.selected) this.finish();
                    else return;
                    event.preventDefault();
                },
                '@keydown.escape'(event) {
                    if (!this.open && this.text() === this.selected) return;
                    event.preventDefault();
                    this.select(this.selected);
                },
            },
            list: {
                ':hidden'() {
                    return !this.open;
                },
                // Der Zeiger darf dem Feld den Fokus nicht nehmen, sonst schlösse sich die Liste vor dem Klick.
                '@mousedown.prevent'() {},
            },
            entry: {
                ':id'() {
                    return this.optionId(this.index);
                },
                ':aria-selected'() {
                    return String(this.index === this.active);
                },
                '@click'() {
                    this.select(this.option);
                },
            },
        };
    });
}

document.addEventListener('alpine:init', () => registerSearchSelect(window.Alpine));
