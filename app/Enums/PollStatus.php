<?php

namespace App\Enums;

enum PollStatus: string
{
    case Draft = 'draft';
    case Active = 'active';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Entwurf',
            self::Active => 'Aktiv',
            self::Archived => 'Archiviert',
        };
    }
}
