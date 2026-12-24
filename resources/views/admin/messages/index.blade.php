<x-member-layout>
    <x-member-page>
        <x-ui.page-header
            eyebrow="Adminbereich"
            title="Kurznachrichten"
            description="Erstelle und verwalte Hinweise für die Kommandozentrale."
        />

        @php($draft = is_string(old('message')) ? old('message') : '')
        <div class="mx-columns-internal mb-6" x-data="{ message: @js($draft) }">
            <x-ui.panel title="Neue Nachricht">
                <form id="admin-message-form" method="POST" action="{{ route('admin.messages.store') }}">
                    @csrf
                    <label class="fieldset">
                        <span class="fieldset-label">Nachricht</span>
                        <textarea id="message" name="message" class="textarea w-full" rows="3" x-model="message"
                            maxlength="140" aria-describedby="message-count" required>{{ $draft }}</textarea>
                    </label>
                    <p id="message-count" class="mt-2 text-sm text-base-content/75"><span x-text="message.length"></span> / 140 Zeichen</p>
                    @error('message')
                        <p role="alert" class="text-error">{{ $message }}</p>
                    @enderror
                    <button class="btn btn-primary mt-4 w-full justify-between" type="submit" form="admin-message-form">
                        Speichern <x-icon name="o-paper-airplane" />
                    </button>
                </form>
            </x-ui.panel>
            <aside class="mx-sheet">
                <h2>Vorschau</h2>
                <p class="mb-3 whitespace-pre-wrap border-l-2 border-primary pl-3" x-show="message" x-text="message"></p>
                <p>Die neue Nachricht erscheint nach dem Speichern in der Kommandozentrale.</p>
                <a class="mx-row-link" href="{{ route('dashboard') }}" wire:navigate>Zur Kommandozentrale</a>
            </aside>
        </div>

        {{-- Bestehende Nachrichten --}}
        <x-ui.panel title="Bestehende Nachrichten" description="Die neuesten Einträge stehen oben und können bei Bedarf direkt wieder entfernt werden.">
            @forelse($messages as $message)
                <div class="flex items-center justify-between py-3 {{ !$loop->last ? 'border-b border-base-200' : '' }}">
                    <div class="flex-1">
                    <div class="text-sm text-base-content mb-1">
                            {{ $message->created_at->format('d.m.Y H:i') }} &ndash; {{ $message->user->name }}
                        </div>
                        <div class="text-base-content">
                            {{ $message->message }}
                        </div>
                    </div>
                    <form method="POST" action="{{ route('admin.messages.destroy', $message) }}" class="ml-4">
                        @csrf
                        @method('DELETE')
                        <x-ui.icon-action
                            type="submit"
                            icon="o-trash"
                            class="btn-ghost btn-sm text-error"
                            onclick="return confirm('Nachricht löschen?')"
                            tooltip="Löschen"
                            tooltip-align="end"
                        />
                    </form>
                </div>
            @empty
                <div class="text-center py-8 text-base-content">
                    <x-icon name="o-chat-bubble-left-right" class="w-12 h-12 mx-auto mb-2" />
                    <p>Keine Nachrichten vorhanden.</p>
                </div>
            @endforelse
        </x-ui.panel>
    </x-member-page>
</x-member-layout>
