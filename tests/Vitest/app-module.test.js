import { vi } from 'vitest';


afterEach(() => {
  vi.unstubAllGlobals();
  vi.restoreAllMocks();
});

async function loadApp({ existingAlpine } = {}) {
  vi.resetModules();
  window.localStorage.clear();
  document.body.innerHTML = '';
  document.documentElement.className = '';
  document.documentElement.dataset.theme = 'einschlag';
  // Preserve the original descriptors even when bootstrap creates these globals.
  for (const name of ['L', 'Alpine']) {
    vi.stubGlobal(name, undefined);
    delete window[name];
  }

  vi.doMock('../../resources/js/bootstrap.js', () => ({}));
  vi.doMock('../../resources/js/features/index.js', () => ({}));
  vi.doMock('../../resources/js/alpine/char-editor.js', () => ({}));
  vi.doMock('../../resources/js/alpine/hoerbuch-role-repeater.js', () => ({}));
  vi.doMock('leaflet', () => ({ default: {} }));

  const anchorPlugin = { name: 'anchor' };
  const focusPlugin = { name: 'focus' };
  const persistPlugin = { name: 'persist' };
  const collapsePlugin = { name: 'collapse' };

  // Mock Alpine.js and its plugins
  const mockAlpine = {
    plugin: vi.fn(),
    start: vi.fn(),
    _x_dataStack: undefined,
    version: '3.15.4',
  };
  vi.doMock('alpinejs', () => ({ default: mockAlpine }));
  vi.doMock('@alpinejs/anchor', () => ({ default: anchorPlugin }));
  vi.doMock('@alpinejs/focus', () => ({ default: focusPlugin }));
  vi.doMock('@alpinejs/persist', () => ({ default: persistPlugin }));
  vi.doMock('@alpinejs/collapse', () => ({ default: collapsePlugin }));

  if (existingAlpine) {
    window.Alpine = existingAlpine;
  }

  await import('../../resources/js/app.js');
  return {
    mockAlpine,
    plugins: {
      anchorPlugin,
      focusPlugin,
      persistPlugin,
      collapsePlugin,
    },
  };
}

describe('app module', () => {
  test('bridges object and array Livewire toast payloads to maryUI', async () => {
    await loadApp();
    const callbacks = [];
    vi.stubGlobal('Livewire', { hook: vi.fn(), on: vi.fn((name, callback) => callbacks.push(callback)) });
    vi.stubGlobal('toast', vi.fn());
    document.dispatchEvent(new Event('livewire:init'));
    const toast = callbacks.at(-1);
    toast({ type: 'success', title: 'Gespeichert', description: 'Fertig', timeout: 42, position: 'toast-top' });
    expect(window.toast).toHaveBeenLastCalledWith({ toast: expect.objectContaining({ title: 'Gespeichert', css: 'alert-success', timeout: 42 }) });
    toast([{}]);
    expect(window.toast).toHaveBeenLastCalledWith({ toast: expect.objectContaining({ title: '', css: 'alert-info', timeout: 3000 }) });
    toast({ type: 'unknown' });
    delete window.toast;
    expect(() => toast({})).not.toThrow();
    delete window.Livewire;
  });
  test('does not load Leaflet on ordinary pages', async () => {
    await loadApp();
    expect(window.L).toBeUndefined();
  });

  test('registers all Alpine plugins required by the layout', async () => {
    const { mockAlpine, plugins } = await loadApp();

    expect(mockAlpine.plugin).toHaveBeenCalledTimes(4);
    expect(mockAlpine.plugin).toHaveBeenNthCalledWith(1, plugins.anchorPlugin);
    expect(mockAlpine.plugin).toHaveBeenNthCalledWith(2, plugins.focusPlugin);
    expect(mockAlpine.plugin).toHaveBeenNthCalledWith(3, plugins.persistPlugin);
    expect(mockAlpine.plugin).toHaveBeenNthCalledWith(4, plugins.collapsePlugin);
  });

  test('does not re-register Alpine plugins when Livewire Alpine already exists', async () => {
    const livewireAlpine = {
      plugin: vi.fn(),
      start: vi.fn(),
      persist: vi.fn(),
      version: '3.15.4-livewire',
    };

    const { mockAlpine } = await loadApp({ existingAlpine: livewireAlpine });

    expect(mockAlpine.plugin).not.toHaveBeenCalled();
    expect(mockAlpine.start).not.toHaveBeenCalled();
    expect(livewireAlpine.plugin).not.toHaveBeenCalled();
    expect(livewireAlpine.start).not.toHaveBeenCalled();
  });
});
