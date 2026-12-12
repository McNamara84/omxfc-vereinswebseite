<?php

/*
|--------------------------------------------------------------------------
| Regionalstammtische
|--------------------------------------------------------------------------
|
| Aktuell regelmäßig stattfindende Regionalstammtische. Die Liste speist
| die Mitgliederkarte und die Kennzahl auf der Startseite. Ein eingestellter
| Stammtisch wird hier entfernt.
|
*/

return [
    'stammtische' => [
        [
            'name' => 'Regionalstammtisch München',
            'lat' => 48.12896638040895,
            'lon' => 11.609687426607499,
            'address' => 'München, Bayern',
            'info' => 'Jeden ersten Donnerstag im Monat',
        ],
        [
            'name' => 'Regionalstammtisch Berlin',
            'lat' => 52.4612530430613,
            'lon' => 13.318158251047139,
            'address' => 'Berlin',
            'info' => 'Jeden siebten Tag in geraden Monaten',
        ],
        [
            'name' => 'Regionalstammtisch Brandenburg',
            'lat' => 52.40084391069621,
            'lon' => 13.0538574534862,
            'address' => 'Brandenburg',
            'info' => 'Jeden siebten Tag in ungeraden Monaten',
        ],
    ],
];
