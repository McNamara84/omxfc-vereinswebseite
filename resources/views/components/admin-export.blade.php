@props(['action', 'label', 'submit', 'description'])

<div x-data>
    <button {{ $attributes->class('btn') }} type="button" @click="$refs.download.showModal()">
        <x-icon name="o-arrow-down-tray" /> {{ $label }}
    </button>
    <dialog class="mx-confirm" aria-labelledby="export-title" x-ref="download" @close="$refs.exportForm.reset()">
        <form method="POST" action="{{ $action }}" x-ref="exportForm" @submit="$refs.download.close()">
            @csrf
            <h3 id="export-title">{{ $label }}</h3>
            <p class="my-4">{{ $description }}</p>
            <label for="export-password">Aktuelles Passwort</label>
            <input id="export-password" class="input w-full" type="password" name="password"
                autocomplete="current-password" required autofocus>
            <div class="modal-action flex-wrap gap-2">
                <button class="btn btn-ghost" type="button" @click="$refs.download.close()">Abbrechen</button>
                <button class="btn btn-primary" type="submit">{{ $submit }}</button>
            </div>
        </form>
    </dialog>
</div>
