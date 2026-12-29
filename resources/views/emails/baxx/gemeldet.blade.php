<x-mail::message>
# Zahlung für einen Baxx-Kauf prüfen

Ein Mitglied hat gemeldet, dass es bezahlt hat.

- **Kaufnummer:** {{ $purchase->number }}
- **Mitglied:** {{ $memberName }}
- **Paket:** {{ $purchase->label }}

Prüfe in PayPal, ob das Geld eingegangen ist. Die Baxx werden erst nach deiner Bestätigung gutgeschrieben.

<x-mail::button :url="$purchasesUrl">
Zu den Baxx-Käufen
</x-mail::button>
</x-mail::message>
