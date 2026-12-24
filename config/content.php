<?php

return [
    'kontakt' => [
        'email' => 'vorstand@maddrax-fanclub.de',
        'telefon' => '+49 179 4218330',
        'strasse' => 'Guido-Seeber-Weg 12',
        'ort' => '14480 Potsdam',
        'social' => [
            'Facebook' => 'https://www.facebook.com/mxikon',
            'Instagram' => 'https://www.instagram.com/offizieller_maddrax_fanclub/',
            'YouTube' => 'https://www.youtube.com/@mxikon',
        ],
    ],
    'home' => [
        'hero' => [
            'eyebrow' => 'Offizieller MADDRAX Fanclub e. V.',
            'meta_description_template' => 'Aktuelle Projekte, Chronik und Vorteile einer Mitgliedschaft im offiziellen MADDRAX Fanclub e. V. sowie %d Community-Rezensionen zu MADDRAX-Romanen.',
        ],
        'stats' => [
            [
                'title' => 'Aktive Mitglieder',
                'value_key' => 'memberCount',
                'icon' => 'o-user-group',
                'description' => 'Gemeinschaft, die sich regelmäßig austauscht und Projekte voranbringt.',
                'description_id' => 'stat-members-description',
                'sr_text_template' => '%d aktive Mitglieder',
            ],
            [
                'title' => 'Rezensionen',
                'value_key' => 'reviewCount',
                'icon' => 'o-book-open',
                'description' => 'Lesetipps und Eindrücke zu den Romanen unserer Lieblingsserie.',
                'description_id' => 'stat-reviews-description',
                'sr_text_template' => '%d Rezensionen',
            ],
            [
                'title' => 'Kommentare',
                'value_key' => 'commentCount',
                'icon' => 'o-chat-bubble-left-right',
                'description' => 'Rückmeldungen zu Rezensionen und Fanfiction.',
                'description_id' => 'stat-comments-description',
                'sr_text_template' => '%d Kommentare',
            ],
            [
                'title' => 'Cover-Bewertungen',
                'value_key' => 'coverRatingCount',
                'icon' => 'o-star',
                'description' => 'Bewertungen der Romancover durch unsere Mitglieder.',
                'description_id' => 'stat-cover-ratings-description',
                'sr_text_template' => '%d Cover-Bewertungen',
            ],
            [
                'title' => 'Bundesländer mit Mitgliedern',
                'value_key' => 'germanStateCount',
                'icon' => 'o-map',
                'description' => 'So viele deutsche Bundesländer sind im Verein vertreten.',
                'description_id' => 'stat-german-states-description',
                'sr_text_template' => 'Mitglieder in %d deutschen Bundesländern',
            ],
            [
                'title' => 'Mitglieder in der Schweiz',
                'value_key' => 'swissMemberCount',
                'icon' => 'o-globe-europe-africa',
                'description' => 'Fans, die uns aus der Schweiz begleiten.',
                'description_id' => 'stat-swiss-members-description',
                'sr_text_template' => '%d Mitglieder in der Schweiz',
            ],
            [
                'title' => 'Regelmäßige Regionalstammtische',
                'value_key' => 'regionalStammtischCount',
                'icon' => 'o-map-pin',
                'description' => 'Aktuell stattfindende Treffen vor Ort.',
                'description_id' => 'stat-regional-stammtische-description',
                'sr_text_template' => '%d regelmäßige Regionalstammtische',
            ],
            [
                'title' => 'Organisierte überregionale Fantreffen',
                'value' => 5,
                'icon' => 'o-calendar-days',
                'description' => 'Vom Verein ausgerichtete Fantreffen.',
                'description_id' => 'stat-fantreffen-description',
                'sr_text_template' => '%d organisierte überregionale Fantreffen',
            ],
            [
                'title' => 'Romanangebote in der Romantauschbörse',
                'value_key' => 'bookOfferCount',
                'icon' => 'o-arrows-right-left',
                'description' => 'Romane, die aktuell zum Tausch angeboten werden.',
                'description_id' => 'stat-book-offers-description',
                'sr_text_template' => '%d Romanangebote in der Romantauschbörse',
            ],
            [
                'title' => 'Tauschgesuche in der Romantauschbörse',
                'value_key' => 'bookRequestCount',
                'icon' => 'o-magnifying-glass',
                'description' => 'Romane, die Mitglieder aktuell suchen.',
                'description_id' => 'stat-book-requests-description',
                'sr_text_template' => '%d Tauschgesuche in der Romantauschbörse',
            ],
            [
                'title' => '3D-Modelle',
                'value_key' => 'threeDModelCount',
                'icon' => 'o-cube',
                'description' => 'Downloadbare Modelle aus dem Maddraxiversum.',
                'description_id' => 'stat-3d-models-description',
                'sr_text_template' => '%d downloadbare 3D-Modelle',
            ],
            [
                'title' => 'Rollenspiel-Charaktere',
                'value_key' => 'rpgCharacterCount',
                'icon' => 'o-user-circle',
                'description' => 'Im Charakter-Editor erstellte Charaktere.',
                'description_id' => 'stat-rpg-characters-description',
                'sr_text_template' => '%d Rollenspiel-Charaktere',
            ],
        ],
    ],
    'spenden' => [
        'hero' => [
            'eyebrow' => 'Support für den Verein',
            'title' => 'Spenden',
            'description' => 'Der Offizielle MADDRAX Fanclub e. V. bietet Fans der postapokalyptischen Genre-Mix-Serie MADDRAX eine Plattform zum Austausch, für Projekte und für gemeinsame Veranstaltungen.',
            'badges' => [
                'Fantreffen',
                'Serverkosten',
                'Fanprojekte',
            ],
        ],
        'impact' => [
            'title' => 'Was deine Spende ermöglicht',
            'description' => 'Spenden helfen uns bei der Finanzierung der jährlichen Fantreffen sowie der Serverkosten dieser Webseite.',
            'items' => [
                [
                    'eyebrow' => 'Fantreffen',
                    'title' => 'Begegnungen finanzieren',
                    'description' => 'Spenden helfen uns bei Räumen, Material und organisatorischen Kosten rund um unsere Community-Events.',
                ],
                [
                    'eyebrow' => 'Infrastruktur',
                    'title' => 'Webseite stabil halten',
                    'description' => 'Server, Hosting und technische Werkzeuge für unsere Plattform laufen nicht kostenlos im Hintergrund.',
                ],
                [
                    'eyebrow' => 'Projekte',
                    'title' => 'Fanarbeit ermöglichen',
                    'description' => 'Auch Vereins- und Community-Projekte profitieren von einer soliden finanziellen Basis.',
                ],
            ],
        ],
        'transparency' => [
            'title' => 'Transparenz und Kontakt',
            'description' => 'Wenn du Fragen zu Spenden oder Finanzthemen hast, bekommst du hier den direkten Draht.',
            'items' => [
                [
                    'text' => 'Die Spende läuft direkt über PayPal und kann ohne zusätzlichen Vereinszugang abgewickelt werden.',
                ],
                [
                    'prefix' => 'Für Rückfragen rund um Spenden oder Mitgliedsbeiträge erreichst du uns unter ',
                    'email' => 'kassenwart@maddrax-fanclub.de',
                    'suffix' => '.',
                ],
                [
                    'text' => 'Jeder Beitrag hilft, damit Fantreffen, Infrastruktur und Community-Angebote langfristig möglich bleiben.',
                ],
            ],
        ],
        'paypal' => [
            'title' => 'Direkt per PayPal',
            'description' => 'Wenn du uns unmittelbar unterstützen willst, kannst du hier direkt den PayPal-Spendenbutton nutzen.',
            'business' => 'kassenwart@maddrax-fanclub.de',
            'button_alt' => 'Spenden mit PayPal',
            'footer' => 'Der PayPal-Button leitet dich direkt zur sicheren Spendenseite weiter. Vereinsmitglieder und externe Unterstützer:innen können denselben Weg nutzen.',
        ],
    ],
];
