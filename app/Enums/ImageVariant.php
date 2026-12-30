<?php

namespace App\Enums;

/** Verkleinerte Fassung eines hochgeladenen Bildes. Der Wert ist Teil des Dateinamens. */
enum ImageVariant: string
{
    case Large = 'large';
    case Medium = 'medium';
    case Small = 'small';
}
