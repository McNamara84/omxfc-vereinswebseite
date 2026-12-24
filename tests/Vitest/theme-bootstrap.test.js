import { test, expect, vi } from 'vitest';

test('legacy preference events cannot replace the server-rendered palette', async () => {
  vi.resetModules();
  vi.doMock('../../resources/js/bootstrap.js', () => ({}));
  vi.doMock('../../resources/js/features/index.js', () => ({}));
  document.documentElement.dataset.theme = 'einschlag';
  localStorage.setItem('mary-theme', JSON.stringify('coffee'));
  localStorage.setItem('omxfc-theme-explicit', '1');
  try {
    await import('../../resources/js/app.js');
    window.dispatchEvent(new StorageEvent('storage', { key: 'mary-theme', newValue: '"caramellatte"' }));
    document.dispatchEvent(new Event('livewire:navigated'));
    expect(document.documentElement.dataset.theme).toBe('einschlag');
    expect(document.documentElement.classList.contains('dark')).toBe(false);
  } finally {
    localStorage.clear();
    delete document.documentElement.dataset.theme;
  }
});
