<x-member-layout title="Newsletter versenden">
    <x-member-page>
        @php
            $initialTopics = \App\Support\NewsletterTopics::normalize(old('topics', []));

            if ($initialTopics === []) {
                $initialTopics = [\App\Support\NewsletterTopics::initialTopic()];
            }
        @endphp

        {{-- Flash Messages --}}
        @if(session('status'))
            <x-alert icon="o-check-circle" class="alert-success mb-4" dismissible>
                {{ session('status') }}
            </x-alert>
        @endif

        <x-ui.error-summary title="Der Newsletter wurde nicht versendet.">
            Falls du Bilder ausgewählt hattest, wähle sie vor dem nächsten Versuch bitte erneut aus.
        </x-ui.error-summary>

        <x-ui.page-header
            eyebrow="Adminbereich"
            title="Newsletter versenden"
            description="Wähle die Empfänger und prüfe vor dem Versand alle Themen und Bilder."
        />

        <div class="mx-columns-internal">
            <x-ui.panel title="Newsletter-Inhalt" description="Betreff, Rollen und Themenblöcke werden gemeinsam vorbereitet, bevor der Versand bestätigt wird.">

                <form x-data="newsletterForm(@js($initialTopics))" x-ref="form" @submit.prevent="review(true)" method="POST" action="{{ route('newsletter.send') }}" enctype="multipart/form-data">
                    @csrf

                    {{-- Betreff --}}
                    <div class="mb-4">
                        <x-input label="Betreff" id="subject" name="subject" :value="old('subject')" required />
                    </div>

                    {{-- Zielgruppen --}}
                    <fieldset class="mb-4">
                        <legend class="label-text">Zielgruppen</legend>
                        <div class="mt-2 grid gap-2 sm:grid-cols-2">
                            @foreach($roles as $role)
                                <x-checkbox name="roles[]" :value="$role->value" :checked="in_array($role->value, old('roles', [$defaultRole->value]), true)" :label="$role->value" />
                            @endforeach
                        </div>
                    </fieldset>

                    {{-- Dynamische Themen --}}
                    <template x-for="(topic, index) in topics" :key="topic.key">
                        <x-ui.panel class="mb-4 bg-base-200/70 shadow-none">
                            <div class="space-y-3">
                                <input x-bind:name="'topics[' + index + '][key]'" x-model="topic.key" type="hidden">
                                <div>
                                    <label class="label" x-bind:for="'topic-title-' + index">
                                        <span class="label-text">Thema</span>
                                    </label>
                                    <input x-bind:id="'topic-title-' + index" type="text" class="input input-bordered w-full" x-bind:name="'topics[' + index + '][title]'" x-model="topic.title" required />
                                </div>
                                <div>
                                    <label class="label" x-bind:for="'topic-content-' + index">
                                        <span class="label-text">Text</span>
                                    </label>
                                    <textarea x-bind:id="'topic-content-' + index" class="textarea textarea-bordered w-full" rows="6" x-bind:name="'topics[' + index + '][content]'" x-model="topic.content" required></textarea>
                                    <p class="mt-2 text-xs text-base-content/75">Markdown wird unterstützt. Die Formatierung erscheint später im Archiv und in der Mail als HTML.</p>
                                </div>
                                <div>
                                    <label class="label" x-bind:for="'topic-images-' + index">
                                        <span class="label-text">Bilder</span>
                                    </label>
                                    <input x-bind:id="'topic-images-' + index" type="file" x-bind:name="'topics[' + index + '][images][]'" accept="image/jpeg,image/png,image/gif,image/webp" multiple class="file-input file-input-bordered w-full">
                                    <p class="mt-2 text-xs text-base-content/75">Mehrere Bilder pro Thema sind möglich. Unterstützt werden JPG, PNG, GIF und WebP mit jeweils höchstens {{ intdiv(\App\Services\NewsletterImageService::MAX_FILE_SIZE_KB, 1024) }} MB.</p>
                                </div>
                            </div>
                        </x-ui.panel>
                    </template>

                    {{-- Aktions-Buttons --}}
                    <div class="flex flex-wrap gap-2">
                        <x-button type="button" label="Thema hinzufügen" icon="o-plus" class="btn-ghost" @click="addTopic" />
                        <x-button type="button" label="Vorschau" icon="o-eye" class="btn-outline" @click="review(false)" />
                        <x-button type="submit" label="Versenden" icon="o-paper-airplane" class="btn-primary" />
                    </div>

                    <dialog x-ref="preview" class="mx-confirm mx-confirm-wide" aria-labelledby="newsletter-preview-heading">
                        <h2 id="newsletter-preview-heading" x-text="sending ? 'Wirklich Newsletter versenden?' : 'Inhaltsvorschau'"></h2>
                        <dl class="mx-facts">
                            <div><dt>Betreff</dt><dd x-text="subject"></dd></div>
                            <div><dt>Zielgruppen</dt><dd x-text="recipients"></dd></div>
                        </dl>
                        <p class="mb-4 text-sm text-base-content/75">Hier siehst du die Texte in Markdown und die Dateinamen der Bilder. Beim Versand wird das Markdown formatiert.</p>
                        <template x-for="(topic, index) in topics" :key="topic.key">
                            <section class="border-t border-base-300 py-4">
                                <h3 x-text="topic.title"></h3>
                                <p class="my-2 whitespace-pre-wrap" x-text="topic.content"></p>
                                <p class="text-sm text-base-content/75" x-text="images[index]"></p>
                            </section>
                        </template>
                        <div class="modal-action flex-wrap gap-2">
                            <button type="button" autofocus class="btn btn-ghost" @click="$refs.preview.close()">Abbrechen</button>
                            <button type="button" x-show="sending" class="btn btn-primary" @click="$el.disabled = true; $refs.form.submit()">Ja, versenden</button>
                        </div>
                    </dialog>
                </form>
            </x-ui.panel>
            <aside class="mx-sheet">
                <h2>Newsletter-Archiv</h2>
                <a class="mx-row-link" href="{{ route('newsletter.archiv.admin.index') }}" wire:navigate>Ausgaben verwalten</a>
                <a class="mx-row-link" href="{{ route('newsletter.archiv.index') }}" wire:navigate>Mitgliederansicht</a>
            </aside>
        </div>
    </x-member-page>

    @push('scripts')
        <script>
            function newsletterForm(initialTopics) {
                return {
                    topics: initialTopics.map(topic => ({
                        key: topic.key || crypto.randomUUID(),
                        title: topic.title || '',
                        content: topic.content || '',
                    })),
                    sending: false,
                    subject: '',
                    recipients: '',
                    images: [],
                    addTopic() {
                        this.topics.push({ key: crypto.randomUUID(), title: '', content: '' });
                    },
                    review(sending) {
                        const fields = new FormData(this.$refs.form);
                        this.sending = sending;
                        this.subject = fields.get('subject') || 'Ohne Betreff';
                        this.recipients = fields.getAll('roles[]').join(', ') || 'Keine Auswahl';
                        this.images = this.topics.map((topic, index) =>
                            fields.getAll('topics[' + index + '][images][]').map(file => file.name).filter(Boolean).join(', ')
                        );
                        this.$refs.preview.showModal();
                    }
                };
            }
        </script>
    @endpush
</x-member-layout>
