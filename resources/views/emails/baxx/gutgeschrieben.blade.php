<x-mail::message>
# Danke für deinen Kauf!

Deine Zahlung für {{ $purchase->number }} ist eingegangen. Wir haben dir {{ $purchase->baxx }} Baxx gutgeschrieben.

<x-mail::button :url="$rewardsUrl">
Zu den Belohnungen
</x-mail::button>
</x-mail::message>
