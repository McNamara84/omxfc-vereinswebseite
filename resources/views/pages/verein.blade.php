<x-app-layout title="Der Verein – Offizieller MADDRAX Fanclub e. V.">
    <x-einschlag.subnav href="#zahlen" label="Zu den Zahlen" />
    <x-einschlag.club :values="$statValues" standalone />
    <x-einschlag.join />
    <x-einschlag.more />
</x-app-layout>
