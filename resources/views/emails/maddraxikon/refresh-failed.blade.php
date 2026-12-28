<x-mail::message>
# Romandaten nicht vollständig aktualisiert

Beim Abruf aus dem Maddraxikon sind Serien fehlgeschlagen. Ihr bisheriger Datenstand bleibt erhalten. Neu erschienene Romane dieser Serien fehlen auf der Website, bis ein Abruf gelingt.

## Fehlgeschlagen

@foreach ($failures as $series => $message)
- **{{ $series }}:** {{ $message }}
@endforeach

@if ($updatedSeries !== [])
## Aktualisiert

{{ implode(', ', $updatedSeries) }}

@endif
Der nächste nächtliche Abruf versucht es erneut. Eine einzelne Serie lässt sich mit `php artisan books:refresh --series=…` nachladen.

{{ config('app.name') }}
</x-mail::message>
