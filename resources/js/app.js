import './bootstrap';
import omxfcLogoUrl from '../images/omxfc-logo.png';

// Blade-only Logo fuer Vite::asset im Manifest halten.
void omxfcLogoUrl;

// Alpine.js initialisieren (Logik in alpine-init.js für Testbarkeit extrahiert)
import Alpine from 'alpinejs';
import anchor from '@alpinejs/anchor';
import collapse from '@alpinejs/collapse';
import focus from '@alpinejs/focus';
import persist from '@alpinejs/persist';
import './cover-ratings/session';
import './navigation-search';
import './ux';
import { scheduleInitAlpine } from './alpine-init';

scheduleInitAlpine(Alpine, [anchor, focus, persist, collapse]);

import './alpine/hoerbuch-role-repeater';
import { registerMarkdownEditorLifecycle } from './reviews/markdown-editor';
import './todos';
import './dashboard';
import './mitglieder/accessibility';
import './romantausch-dropzone';

import './tours/runner';

// Wire-navigate-kompatible Module (Dual-Event-Listener)
import './romantausch/serien-filter';

import './features';
import './statistik-navigation';

registerMarkdownEditorLifecycle();

// Toast-Bridge: Livewire dispatch('toast') → maryUI window.toast()
// Livewire-Komponenten nutzen $this->dispatch('toast', type: '...', title: '...'),
// maryUI <x-toast /> hört aber auf 'mary-toast' Window-Events via window.toast().
document.addEventListener('livewire:init', () => {
    const cssMap = { success: 'alert-success', error: 'alert-error', warning: 'alert-warning', info: 'alert-info' };

    Livewire.on('toast', (params) => {
        const data = Array.isArray(params) ? params[0] : params;
        const type = data.type || 'info';

        if (typeof window.toast === 'function') {
            window.toast({
                toast: {
                    title: data.title || '',
                    description: data.description || '',
                    css: cssMap[type] || 'alert-info',
                    timeout: data.timeout || 3000,
                    position: data.position || 'toast-top toast-end',
                    noProgress: false,
                },
            });
        }
    });
});
