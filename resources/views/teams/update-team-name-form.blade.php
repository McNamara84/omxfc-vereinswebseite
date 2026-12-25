<div>
    <div class="flex items-center mb-6">
        <x-einschlag.avatar :user="$team->owner" class="size-12" />
        <div class="ms-4 leading-tight">
            <div class="text-base-content font-medium">{{ $team->owner->name }}</div>
            <div class="text-base-content/70 text-sm">{{ $team->owner->email }}</div>
        </div>
    </div>

    <form wire:submit="updateTeamName">
        <x-input
            label="Name der Arbeitsgruppe"
            wire:model="state.name"
            errorField="name"
            :disabled="! Gate::check('update', $team)"
        />

        @if (Gate::check('update', $team))
            <div class="mt-6 flex items-center justify-end">
                <x-button type="submit" label="Änderung speichern" class="btn-primary w-full justify-between" icon-right="o-arrow-right" />
            </div>
        @endif
    </form>
</div>
