<?php

declare(strict_types=1);

namespace App\Support;

/** Regionen mit eigenem Ortsatlas. Der Wert ist zugleich der Name der Katalogdatei. */
enum MaddraxiversumRegionPlan: string
{
    case Waashton = 'waashton';
    case Maryland = 'maryland';
    case Floydaa = 'floydaa';
    case Virginia = 'virginia';
    case Tennessee = 'tennessee';
    case NorthCarolina = 'north-carolina';
    case SouthCarolina = 'south-carolina';
    case Georgia = 'georgia';
    case Texx = 'texx';
    case Arkansas = 'arkansas';
    case NewMexico = 'new-mexico';
    case Oklahoma = 'oklahoma';
    case Arizona = 'arizona';
    case Nevada = 'nevada';
    case Calfoonien = 'calfoonien';
    case Oregon = 'oregon';
    case Washington = 'washington';
    case BritischKolumbien = 'britisch-kolumbien';
    case Yukon = 'yukon';
    case Alaska = 'alaska';
    case Tschukotka = 'tschukotka';
    case NordwestTerritorien = 'nordwest-territorien';
    case Magadan = 'magadan';
    case Tjumen = 'tjumen';
    case Komi = 'komi';
    case Perm = 'perm';
    case Poolen = 'poolen';
    case Swerdlowsk = 'swerdlowsk';

    /** Region, deren Freischaltung den Plan öffnet. */
    public function country(): string
    {
        return $this === self::Waashton ? 'district-of-columbia' : $this->value;
    }

    public function label(): string
    {
        return match ($this) {
            self::NorthCarolina => 'North Carolina',
            self::SouthCarolina => 'South Carolina',
            self::NewMexico => 'New Mexico',
            self::BritischKolumbien => 'Britisch-Kolumbien',
            self::Yukon => 'Yukon-Territorium',
            self::NordwestTerritorien => 'Nordwest-Territorien',
            default => $this->name,
        };
    }

    public function title(): string
    {
        return match ($this) {
            self::Waashton => 'Stadtplan von Waashton',
            self::Maryland => 'Ortspläne von Maryland',
            self::Yukon => 'Schauplätze im Yukon-Territorium',
            self::Alaska => 'Schauplätze in Alaska',
            self::Tschukotka => 'Schauplätze in Tschukotka',
            self::NordwestTerritorien => 'Schauplätze in den Nordwest-Territorien',
            self::Magadan, self::Tjumen, self::Swerdlowsk => "Schauplätze in der Oblast {$this->label()}",
            self::Komi => 'Schauplätze in der Republik Komi',
            self::Perm => 'Schauplätze in der Region Perm',
            default => "Schauplätze von {$this->label()}",
        };
    }

    public function drawing(string $name): string
    {
        return resource_path("maps/maddraxiversum/{$this->value}/{$name}.svg");
    }
}
