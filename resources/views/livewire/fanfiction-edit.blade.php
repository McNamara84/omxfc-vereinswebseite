<x-member-page class="max-w-4xl">
    <x-ui.page-header
        eyebrow="Vorstand"
        title="Fanfiction bearbeiten"
        description="Aktualisiere Inhalt, Autorenschaft, Bilder und den Veröffentlichungsstatus bestehender Geschichten."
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

    <x-ui.panel title="Storydaten" description="Bearbeite Text, Bilder und Status der ausgewählten Fanfiction, ohne Vorschau- oder Löschlogik zu verlieren.">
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

            {{-- Vorhandene Bilder --}}
            @if(count($existingPhotos) > 0)
                <div class="form-control w-full">
                    <label class="label">
                        <span class="label-text font-medium">Vorhandene Bilder</span>
                    </label>
                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-4">
                        @foreach($existingPhotos as $photo)
                            <div class="relative group cursor-pointer" wire:click="togglePhotoRemoval('{{ $photo }}')">
                                <img src="{{ App\Models\Fanfiction::photoUrl($photo, App\Enums\ImageVariant::Small) }}" alt="Fanfiction Bild"
                                     class="w-full h-24 object-cover rounded border transition-all
                                            {{ in_array($photo, $photosToRemove) ? 'opacity-50 border-error border-2' : 'border-base-200' }}">
                                <div class="absolute inset-0 bg-black/50 flex items-center justify-center opacity-0 group-hover:opacity-100 transition rounded
                                            {{ in_array($photo, $photosToRemove) ? 'opacity-100' : '' }}">
                                    <span class="text-white text-sm">
                                        @if(in_array($photo, $photosToRemove))
                                            <x-icon name="o-check" class="w-5 h-5 text-error" /> Wird gelöscht
                                        @else
                                            <x-icon name="o-trash" class="w-5 h-5" /> Löschen
                                        @endif
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <label class="label">
                        <span class="label-text-alt">Klicke auf ein Bild, um es zum Löschen zu markieren.</span>
                    </label>
                </div>
            @endif

            <x-file
                wire:model="newPhotos"
                label="Neue Bilder hinzufügen (optional)"
                accept="image/jpeg,image/png,image/webp"
                hint="Erlaubte Formate: JPG, PNG, WebP. Max. 2 MB pro Bild. Insgesamt max. 10 Bilder."
                multiple
            />
            @error('newPhotos')
                <p class="text-sm text-error mt-1" role="alert">{{ $message }}</p>
            @enderror
            @error('newPhotos.*')
                <p class="text-sm text-error mt-1" role="alert">{{ $message }}</p>
            @enderror

            <x-alert icon="o-information-circle">
                <strong>Status:</strong>
                @if($this->fanfiction->status === \App\Enums\FanfictionStatus::Published)
                    <x-badge value="Veröffentlicht" class="badge-success ml-2" icon="o-check-circle" />
                    ({{ $this->fanfiction->published_at->format('d.m.Y H:i') }})
                @else
                    <x-badge value="Entwurf" class="badge-warning ml-2" icon="o-pencil-square" />
                @endif
            </x-alert>

            <x-slot:actions>
                <x-button
                    label="Abbrechen"
                    link="{{ route('admin.fanfiction.index') }}" wire:navigate
                    class="btn-ghost"
                />
                <x-button
                    type="submit"
                    label="Änderungen speichern"
                    icon="o-check"
                    class="btn-primary"
                    spinner="save"
                />
            </x-slot:actions>
        </x-form>
    </x-ui.panel>
</x-member-page>
