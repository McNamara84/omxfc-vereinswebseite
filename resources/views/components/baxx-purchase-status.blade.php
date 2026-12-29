@props(['status'])

<x-badge :value="$status->label()" @class([
    'whitespace-nowrap',
    match ($status) {
        \App\Enums\BaxxPurchaseStatus::Open => 'badge-warning',
        \App\Enums\BaxxPurchaseStatus::Reported => 'badge-info',
        \App\Enums\BaxxPurchaseStatus::Confirmed => 'badge-success',
        default => 'badge-ghost',
    },
]) />
