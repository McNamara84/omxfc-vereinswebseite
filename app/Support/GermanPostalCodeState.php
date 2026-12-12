<?php

namespace App\Support;

/**
 * Ordnet deutsche Postleitzahlen ihrem Bundesland zu.
 *
 * Postleitzahlbereiche folgen nicht exakt den Landesgrenzen. Die Tabelle
 * bildet die Bereiche bis auf einzelne Grenzorte ab und genügt damit für
 * Aggregationen wie „Mitglieder in x Bundesländern“, nicht aber für eine
 * verbindliche Zuordnung einzelner Adressen.
 */
final class GermanPostalCodeState
{
    /**
     * Aufsteigend sortierte, lückenlose Bereiche [von, bis, Bundesland].
     *
     * @var list<array{int, int, string}>
     */
    private const array RANGES = [
        [1001, 1936, 'Sachsen'],
        [1937, 1998, 'Brandenburg'],
        [1999, 2999, 'Sachsen'],
        [3000, 3253, 'Brandenburg'],
        [3254, 4599, 'Sachsen'],
        [4600, 4639, 'Thüringen'],
        [4640, 4889, 'Sachsen'],
        [4890, 4938, 'Brandenburg'],
        [4939, 6548, 'Sachsen-Anhalt'],
        [6549, 6578, 'Thüringen'],
        [6579, 6999, 'Sachsen-Anhalt'],
        [7000, 7999, 'Thüringen'],
        [8000, 9999, 'Sachsen'],
        [10000, 14199, 'Berlin'],
        [14200, 16999, 'Brandenburg'],
        [17000, 17259, 'Mecklenburg-Vorpommern'],
        [17260, 17291, 'Brandenburg'],
        [17292, 19270, 'Mecklenburg-Vorpommern'],
        [19271, 19273, 'Niedersachsen'],
        [19274, 19306, 'Mecklenburg-Vorpommern'],
        [19307, 19369, 'Brandenburg'],
        [19370, 19999, 'Mecklenburg-Vorpommern'],
        [20000, 21149, 'Hamburg'],
        [21150, 21449, 'Niedersachsen'],
        [21450, 21521, 'Schleswig-Holstein'],
        [21522, 21522, 'Niedersachsen'],
        [21523, 21529, 'Schleswig-Holstein'],
        [21530, 21999, 'Niedersachsen'],
        [22000, 22769, 'Hamburg'],
        [22770, 23919, 'Schleswig-Holstein'],
        [23920, 23999, 'Mecklenburg-Vorpommern'],
        [24000, 25999, 'Schleswig-Holstein'],
        [26000, 27482, 'Niedersachsen'],
        [27483, 27498, 'Schleswig-Holstein'],
        [27499, 27499, 'Hamburg'],
        [27500, 27580, 'Bremen'],
        [27581, 27999, 'Niedersachsen'],
        [28000, 28779, 'Bremen'],
        [28780, 29399, 'Niedersachsen'],
        [29400, 29416, 'Sachsen-Anhalt'],
        [29417, 31999, 'Niedersachsen'],
        [32000, 33999, 'Nordrhein-Westfalen'],
        [34000, 34329, 'Hessen'],
        [34330, 34355, 'Niedersachsen'],
        [34356, 34399, 'Hessen'],
        [34400, 34439, 'Nordrhein-Westfalen'],
        [34440, 36399, 'Hessen'],
        [36400, 36999, 'Thüringen'],
        [37000, 37199, 'Niedersachsen'],
        [37200, 37299, 'Hessen'],
        [37300, 37399, 'Thüringen'],
        [37400, 37650, 'Niedersachsen'],
        [37651, 37699, 'Nordrhein-Westfalen'],
        [37700, 38479, 'Niedersachsen'],
        [38480, 38489, 'Sachsen-Anhalt'],
        [38490, 38799, 'Niedersachsen'],
        [38800, 39999, 'Sachsen-Anhalt'],
        [40000, 48454, 'Nordrhein-Westfalen'],
        [48455, 48465, 'Niedersachsen'],
        [48466, 48479, 'Nordrhein-Westfalen'],
        [48480, 48480, 'Niedersachsen'],
        [48481, 48487, 'Nordrhein-Westfalen'],
        [48488, 48489, 'Niedersachsen'],
        [48490, 48496, 'Nordrhein-Westfalen'],
        [48497, 48531, 'Niedersachsen'],
        [48532, 48999, 'Nordrhein-Westfalen'],
        [49000, 49460, 'Niedersachsen'],
        [49461, 49549, 'Nordrhein-Westfalen'],
        [49550, 49999, 'Niedersachsen'],
        [50000, 53399, 'Nordrhein-Westfalen'],
        [53400, 53580, 'Rheinland-Pfalz'],
        [53581, 53604, 'Nordrhein-Westfalen'],
        [53605, 53619, 'Rheinland-Pfalz'],
        [53620, 53999, 'Nordrhein-Westfalen'],
        [54000, 55245, 'Rheinland-Pfalz'],
        [55246, 55246, 'Hessen'],
        [55247, 55251, 'Rheinland-Pfalz'],
        [55252, 55252, 'Hessen'],
        [55253, 56999, 'Rheinland-Pfalz'],
        [57000, 57499, 'Nordrhein-Westfalen'],
        [57500, 57699, 'Rheinland-Pfalz'],
        [57700, 59999, 'Nordrhein-Westfalen'],
        [60000, 63699, 'Hessen'],
        [63700, 63999, 'Bayern'],
        [64000, 65556, 'Hessen'],
        [65557, 65582, 'Rheinland-Pfalz'],
        [65583, 65622, 'Hessen'],
        [65623, 65629, 'Rheinland-Pfalz'],
        [65630, 65999, 'Hessen'],
        [66000, 66459, 'Saarland'],
        [66460, 66509, 'Rheinland-Pfalz'],
        [66510, 66839, 'Saarland'],
        [66840, 67999, 'Rheinland-Pfalz'],
        [68000, 68518, 'Baden-Württemberg'],
        [68519, 68519, 'Hessen'],
        [68520, 68600, 'Baden-Württemberg'],
        [68601, 68649, 'Hessen'],
        [68650, 69238, 'Baden-Württemberg'],
        [69239, 69239, 'Hessen'],
        [69240, 69433, 'Baden-Württemberg'],
        [69434, 69434, 'Hessen'],
        [69435, 69482, 'Baden-Württemberg'],
        [69483, 69488, 'Hessen'],
        [69489, 69508, 'Baden-Württemberg'],
        [69509, 69509, 'Hessen'],
        [69510, 69516, 'Baden-Württemberg'],
        [69517, 69518, 'Hessen'],
        [69519, 76710, 'Baden-Württemberg'],
        [76711, 76891, 'Rheinland-Pfalz'],
        [76892, 79999, 'Baden-Württemberg'],
        [80000, 87999, 'Bayern'],
        [88000, 88099, 'Baden-Württemberg'],
        [88100, 88179, 'Bayern'],
        [88180, 89199, 'Baden-Württemberg'],
        [89200, 89499, 'Bayern'],
        [89500, 89999, 'Baden-Württemberg'],
        [90000, 96500, 'Bayern'],
        [96501, 96529, 'Thüringen'],
        [96530, 97859, 'Bayern'],
        [97860, 97900, 'Baden-Württemberg'],
        [97901, 97909, 'Bayern'],
        [97910, 97999, 'Baden-Württemberg'],
        [98000, 99999, 'Thüringen'],
    ];

    public static function resolve(?string $postalCode): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $postalCode);

        if ($digits === null || strlen($digits) !== 5) {
            return null;
        }

        $code = (int) $digits;

        foreach (self::RANGES as [$from, $to, $state]) {
            if ($code < $from) {
                return null;
            }

            if ($code <= $to) {
                return $state;
            }
        }

        return null;
    }
}
