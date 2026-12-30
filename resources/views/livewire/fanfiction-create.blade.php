<x-member-page class="max-w-4xl">
    <x-ui.page-header
        eyebrow="Vorstand"
        title="Neue Fanfiction erstellen"
        description="Lege neue Geschichten mit Mitglieds- oder Gastautorenschaft an, bereite Bilder vor und prüfe den Markdown-Inhalt vor dem Speichern."
    >
        <x-slot:actions>
            <x-button
                label="Zurück"
                icon="o-arrow-left"
                link="{{ route('admin.fanfiction.index') }}" wire:navigate
                class="btn-ghost"
            />
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.panel title="Storydaten" description="Erfasse Metadaten, Inhalt, Bilder und Veröffentlichungsstatus der neuen Fanfiction.">
        <x-form wire:submit="save">
            <x-input
                wire:model="title"
                label="Titel der Geschichte"
                placeholder="z.B. Die Rückkehr nach Dorado"
                required
            />

            <div class="form-control w-full">
                <label class="label">
                    <span class="label-text font-medium">Autor-Typ</span>
                </label>
                <div class="flex gap-6">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="radio" wire:model.live="authorType" value="member" class="radio radio-primary">
                        <span>Vereinsmitglied</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="radio" wire:model.live="authorType" value="external" class="radio radio-primary">
                        <span>Externer Autor</span>
                    </label>
                </div>
                @error('authorType')
                    <p class="text-sm text-error mt-1">{{ $message }}</p>
                @enderror
            </div>

            @if($authorType === 'member')
                <x-select
                    wire:model.live="userId"
                    label="Mitglied auswählen"
                    :options="$this->memberOptions"
                    option-value="id"
                    option-label="name"
                    placeholder="-- Mitglied wählen --"
                />
            @endif

            <x-input
                wire:model="authorName"
                label="Autor-Name"
                hint="Wird bei Vereinsmitgliedern automatisch übernommen."
                :readonly="$authorType === 'member' && $authorName !== ''"
                required
            />

            <div class="form-control w-full">
                <div class="flex items-center justify-between mb-2">
                    <label @if(!$showPreview) for="fanfiction-content" @endif class="label-text font-medium">Geschichte *</label>
                    <x-button
                        wire:click="togglePreview"
                        :label="$showPreview ? 'Editor' : 'Vorschau'"
                        :icon="$showPreview ? 'o-pencil-square' : 'o-eye'"
                        class="btn-ghost btn-sm"
                        type="button"
                        spinner="togglePreview"
                    />
                </div>

                @if($showPreview)
                    <div class="fanfiction-content prose dark:prose-invert max-w-none border border-base-300 rounded-lg p-6 min-h-[20rem] bg-base-100" data-testid="preview-content">
                        @if($previewHtml)
                            {!! $previewHtml !!}
                        @else
                            <p class="text-base-content/75 italic">Kein Inhalt zum Anzeigen.</p>
                        @endif
                    </div>
                @else
                    <x-textarea
                        id="fanfiction-content"
                        wire:model="content"
                        rows="15"
                        hint="Markdown-Formatierung wird unterstützt: **fett**, *kursiv*, > Zitat, etc."
                        class="font-mono"
                        required
                    />
                @endif

                {{-- Bild-Tag Hilfe --}}
                <div class="mt-2 p-3 bg-base-200 rounded-lg text-sm">
                    <p class="font-medium mb-1">Bilder im Text positionieren:</p>
                    <ul class="list-disc list-inside space-y-1 text-base-content/70">
                        <li><code class="text-xs">[bild:1]</code> — Bild 1 zentriert einfügen</li>
                        <li><code class="text-xs">[bild:2:links]</code> — Bild 2, links floatend</li>
                        <li><code class="text-xs">[bild:3:rechts:Beschreibung]</code> — Bild 3, rechts mit Unterschrift</li>
                    </ul>
                    <p class="mt-1 text-base-content/75">Positionen: <code class="text-xs">links</code>, <code class="text-xs">rechts</code>, <code class="text-xs">zentriert</code> (Standard)</p>
                </div>
            </div>

            <x-file
                wire:model="photos"
                label="Bilder (optional, max. 10)"
                accept="image/jpeg,image/png,image/webp"
                hint="Erlaubte Formate: JPG, PNG, WebP. Max. 2 MB pro Bild. Insgesamt max. 10 Bilder."
                multiple
            />
            @error('photos')
                <p class="text-sm text-error mt-1" role="alert">{{ $message }}</p>
            @enderror
            @error('photos.*')
                <p class="text-sm text-error mt-1" role="alert">{{ $message }}</p>
            @enderror

            <div class="form-control w-full">
                <label class="label">
                    <span class="label-text font-medium">Status</span>
                </label>
                <div class="flex gap-6">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="radio" wire:model="status" value="draft" class="radio radio-primary">
                        <span>Als Entwurf speichern</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="radio" wire:model="status" value="published" class="radio radio-primary">
                        <span>Sofort veröffentlichen</span>
                    </label>
                </div>
                @error('status')
                    <p class="text-sm text-error mt-1">{{ $message }}</p>
                @enderror
            </div>

            <x-slot:actions>
                <x-button
                    label="Abbrechen"
                    link="{{ route('admin.fanfiction.index') }}" wire:navigate
                    class="btn-ghost"
                />
                <x-button
                    type="submit"
                    label="Fanfiction speichern"
                    icon="o-document-plus"
                    class="btn-primary"
                    spinner="save"
                />
            </x-slot:actions>
        </x-form>
    </x-ui.panel>
</x-member-page>
