<x-einschlag.access :title="'Einladung zu '.$invitation->team->name" art="buch"
    intro="Du wurdest eingeladen, in dieser Gruppe mitzumachen." heading="Einladung annehmen?">
    <p>Du bist als {{ auth()->user()->email }} angemeldet. Mit deiner Bestätigung trittst du der Gruppe {{ $invitation->team->name }} bei.</p>
    <a class="mx-cta" href="{{ URL::signedRoute('team-invitations.accept', ['invitation' => $invitation]) }}">Einladung annehmen</a>
    <a class="mx-inline mt-4" href="{{ route('dashboard') }}" wire:navigate>Später entscheiden</a>
</x-einschlag.access>
