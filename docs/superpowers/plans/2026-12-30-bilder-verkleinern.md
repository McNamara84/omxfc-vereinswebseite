# Bilder verkleinert ausliefern (Issue #950) – Umsetzungsplan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Ehrenmitglieder, Profilfotos, AG-Logos, Fanfiction-Bilder und Fotogalerie laden in passender Größe statt im Original, auch für bereits hochgeladene Bilder.

**Architecture:** Beim Upload legt ein neuer Dienst `UploadImageVariants` feste WebP-Fassungen neben das Original. Die Ansichten fragen den Dienst nach der passenden Fassung und bekommen das Original nur, solange keine Fassung existiert. Ein Artisan-Befehl im Deployment ergänzt fehlende Fassungen. Die Fotogalerie nutzt die Vorschaubilder, die Nextcloud schon liefert.

**Tech Stack:** Laravel 13, Livewire 4, Intervention Image 4.4 mit GD, Pest, Node-Tests für das Deployment, Nginx.

**Spec:** [Issue #950](https://github.com/McNamara84/omxfc-vereinswebseite/issues/950) und die Entscheidungen des Nutzers vom 30.12.2026 (nächster Abschnitt).

## Entscheidungen

| Frage | Entscheidung |
|---|---|
| Originale hochgeladener Bilder | bleiben auf dem Server neben den kleinen Fassungen |
| Vorhandene Uploads | der Befehl läuft als Schritt im Deployment, auf Test- und Produktivserver |
| Hauptbild der Fotogalerie | 1024 px, darunter der Link „Original herunterladen“ |
| Bild lässt sich nicht verkleinern | der Upload wird mit Meldung am Feld abgelehnt |

**Geprüfte Alternativen:** Pfade der Fassungen in eigenen Datenbankspalten brauchen Migrationen für drei Tabellen und bringen bei festen Dateinamen nichts. Erzeugen beim ersten Aufruf verlagert die Rechenzeit in den Seitenaufbau und widerspricht der Entscheidung zum Deployment.

## Ursachen und Messwerte

- Uploads werden unverändert gespeichert, und jede Ansicht verlinkt diese eine Datei. Fassungen gibt es bisher nur für Cover.
- Live am 30.12.2026: `/ehrenmitglieder` lädt 5.072, 1.036 und 559 KB. Mit 800 px Breite als WebP sind es 85, 95 und 57 KB.
- Die Galerie nutzt das Original auch als Vorschaubild. Der Jahrgang 2025 lädt so 39,1 MB. Die Nextcloud-Vorschaubilder derselben sieben Bilder sind mit 256 px zusammen 0,07 MB groß, mit 1024 px 0,71 MB.
- PHP hat 128 MB Speicherlimit. Das Muster aus `CoverImageProcessor` (eine Kopie des Originals je Fassung) braucht für ein 12-Megapixel-Foto allein 121 MB. Stufenweises Verkleinern braucht 64 bis 73 MB, bei 40 Megapixeln 188 MB. `CoverImageProcessor` bleibt unverändert.

## Global Constraints

- Ausgabeformat ist WebP mit Qualität 82 und ohne Metadaten. GD im Projekt kann kein AVIF.
- Höchstens 40.000.000 Pixel je Upload. Bestehende Dateigrößen-Limits (8 MB, 2 MB) bleiben.
- Kein Bild auf `/ehrenmitglieder` ist größer als 200 KB (204.800 Byte).
- Fassungen liegen im selben Verzeichnis wie das Original: `<name>-small.webp`, `<name>-medium.webp`, `<name>-large.webp`. Kein neues Unterverzeichnis, weil Scheduler und Queue als root laufen.
- Datenbankspalten enthalten weiterhin den Pfad des Originals. Keine Migration.
- Oberflächentexte auf Deutsch. Commits und Pull Request ohne Attributionszeilen.
- `resources/maps` (3,5 GB) bei Suchen und Kopien ausnehmen.
- Ein gemeinsamer Pull Request gegen `main` für alle Aufgaben.

## Review Focus

1. Hochkant aufgenommene Handyfotos (EXIF-Drehung) stehen in jeder Fassung aufrecht. → Aufgabe 2
2. Ein animiertes GIF als Profilfoto sprengt den Speicher nicht. Die Fassungen zeigen das erste Einzelbild. → Aufgabe 2
3. Wer im Bearbeiten-Formular ein altes Fanfiction-Bild entfernt und zugleich ein defektes neues hochlädt, verliert das alte Bild nicht. → Aufgabe 5
4. Fertig gerenderte Fanfiction-Texte liegen unbegrenzt im Cache und dürfen nach der Umrechnung nicht weiter auf das Original zeigen. → Aufgabe 6
5. Dateinamen der Galerie mit Umlaut, Leerzeichen oder `&` ergeben gültige Vorschau-URLs. Schlägt eine Vorschau fehl, erscheint das Original. → Aufgabe 7

---

### Task 1: Bilder der Ehrenmitglieder

**Files:**
- Create: `public/images/ehrenmitglieder/{michael-edelbrock,lucy-guth,ian-rolf-hill,oliver-mueller,michael-schoenenbroecher,jo-zybell}.webp`
- Delete: die sechs `.jpg` im selben Verzeichnis
- Modify: `resources/views/pages/ehrenmitglieder.blade.php`
- Test: `tests/Feature/EhrenmitgliederPageTest.php`

- [ ] **Step 1:** Den bestehenden Test um die alten Annahmen `width="1200"` und `height="1600"` bereinigen und zwei Tests ergänzen:

```php
test('honorary member images stay below 200 KB and use portable file names', function (): void {
    $files = glob(public_path('images/ehrenmitglieder/*'));
    expect($files)->toHaveCount(6);
    foreach ($files as $file) {
        expect(basename($file))->toMatch('/^[a-z0-9-]+\.webp$/')
            ->and(filesize($file))->toBeLessThanOrEqual(204_800);
    }
});

test('every honorary member image exists and declares its real size', function (): void {
    $images = (new Crawler($this->withoutVite()->get('/ehrenmitglieder')->getContent()))->filter('.mx-ehrenmitglieder article img');
    expect($images)->toHaveCount(6);
    $images->each(function (Crawler $image): void {
        $path = public_path(ltrim(parse_url($image->attr('src'), PHP_URL_PATH), '/'));
        expect($path)->toBeFile();
        [$width, $height] = getimagesize($path);
        expect([(int) $image->attr('width'), (int) $image->attr('height')])->toBe([$width, $height]);
    });
});
```

- [ ] **Step 2:** `vendor/bin/pest tests/Feature/EhrenmitgliederPageTest.php` – erwartet: beide neuen Tests schlagen fehl.
- [ ] **Step 3:** Einmalig mit PHP und GD im Container `omxfc-test-php:local` umwandeln: höchstens 800 px breit, nie vergrößern, Qualität 82. Das Skript bleibt außerhalb des Repositorys. Die neue Endung erzwingt zugleich neue URLs, denn Nginx liefert `/images/` mit einem Jahr Cache aus.
- [ ] **Step 4:** In der Ansicht je Mitglied `image`, `width` und `height` mit den echten Maßen angeben und im `<img>` verwenden. Alle sechs Bilder einmal ansehen, besonders Drehung und Bildausschnitt.
- [ ] **Step 5:** Testdatei erneut ausführen – erwartet: grün. Commit.

### Task 2: Dienst für Bildfassungen

**Files:**
- Create: `app/Enums/ImageVariant.php`, `app/Enums/UploadImageType.php`, `app/Exceptions/UploadImageException.php`, `app/Services/Images/UploadImageVariants.php`
- Create: `tests/Concerns/CreatesUploadImages.php`
- Test: `tests/Feature/UploadImageVariantsTest.php`

**Interfaces – Produces:**

```php
enum ImageVariant: string { case Large = 'large'; case Medium = 'medium'; case Small = 'small'; }

enum UploadImageType
{
    case ProfilePhoto; case TeamLogo; case Fanfiction;

    /** @return list<array{variant: ImageVariant, width: int, height: int|null, crop: bool}> größte Fassung zuerst */
    public function sizes(): array;
}

class UploadImageVariants
{
    /** Erzeugt alle Fassungen. Bei einem Fehler bleibt keine Fassung zurück. @throws UploadImageException */
    public function create(string $disk, string $path, UploadImageType $type): void;
    public function isComplete(string $disk, string $path, UploadImageType $type): bool;
    /** Pfad der Fassung oder der Originalpfad, wenn die Fassung fehlt. */
    public function resolve(string $disk, string $path, ImageVariant $variant): string;
    /** Löscht Original und Fassungen. Fehlende Dateien sind kein Fehler. */
    public function delete(string $disk, string $path, UploadImageType $type): void;
    public function variantPath(string $path, ImageVariant $variant): string;
}
```

| Typ | Large | Medium | Small |
|---|---|---|---|
| `ProfilePhoto` | 1200 × 1200, einpassen | 320 × 320, mittig zuschneiden | 128 × 128, mittig zuschneiden |
| `TeamLogo` | – | 800 × 480, einpassen | – |
| `Fanfiction` | 1280 breit | – | 640 breit |

`resolve()` liefert bewusst einen Pfad und keine URL, damit AG-Logos weiter über `asset()` und Profilfotos weiter über die Disk-URL laufen.

- [ ] **Step 1:** Trait `CreatesUploadImages` mit `brokenJpeg(): string` (die ersten 200 Byte eines gültigen JPEG), `oversizedPng(): string` (gültiger PNG-Kopf mit 8000 × 6000 Pixeln, ohne Bilddaten), `rotatedJpeg(): string` (400 × 300, obere Hälfte rot, EXIF-Orientierung 6) und `animatedGif(): string` (drei Bilder: rot, grün, blau).
- [ ] **Step 2:** Tests auf `Storage::fake('public')` schreiben:
  - `profile photos get all three variants without upscaling`: 2000 × 1500 ergibt 1200 × 900, 320 × 320 und 128 × 128 als `image/webp`. 100 × 80 bleibt in keiner Fassung größer als das Original.
  - `rotated photos are upright and carry no metadata`: `rotatedJpeg()` ergibt `large` mit 300 × 400, die rechte Hälfte ist rot, und die Datei enthält kein `Exif`.
  - `animated gifs use only the first frame`: Mitte von `small` ist rot.
  - `transparent logos stay transparent`: Eckpixel eines transparenten PNG hat Alpha 127.
  - `unusable images are rejected without leftovers` mit Dataset `brokenJpeg`, `oversizedPng` und fehlender Datei: wirft `UploadImageException`, und im Verzeichnis liegt höchstens das Original.
  - `resolve falls back to the original` und `delete removes the original and every variant`.
- [ ] **Step 3:** `vendor/bin/pest tests/Feature/UploadImageVariantsTest.php` – erwartet: Fehlschlag, Klassen fehlen.
- [ ] **Step 4:** Dienst umsetzen. Reihenfolge in `create()`:
  1. Maße mit `getimagesizefromstring()` prüfen, bevor dekodiert wird. Über 40.000.000 Pixel: `UploadImageException('Das Bild ist zu groß. Erlaubt sind höchstens 40 Megapixel.')`.
  2. Speicherlimit auf `320M` anheben, falls es niedriger und nicht `-1` ist. `set_time_limit(30)` je Bild, damit zehn Fanfiction-Bilder nicht am Gesamtlimit scheitern.
  3. `new ImageManager(new Driver, autoOrientation: false, decodeAnimation: false)` und `decodeBinary()`.
  4. Nur wenn `exif('IFD0.Orientation')` größer als 1 ist: erst `scaleDown(2560, 2560)`, dann `orient()`. Drehen in voller Größe würde den Speicherbedarf verdoppeln.
  5. Fassungen in der Reihenfolge von `sizes()` aus demselben Objekt ableiten (`scaleDown` oder `coverDown`), kein `clone`. Erst alle kodieren, dann mit Sichtbarkeit `public` speichern. Schlägt ein Speichern fehl, die bereits geschriebenen Fassungen löschen.
  6. Jeder andere Fehler wird zu `UploadImageException('Das Bild konnte nicht verarbeitet werden. Bitte wähle eine andere Datei.', previous: $e)`.
- [ ] **Step 5:** Testdatei erneut ausführen – erwartet: grün. Commit.

### Task 3: Profilfotos

**Files:**
- Modify: `app/Actions/Fortify/UpdateUserProfileInformation.php`, `app/Models/User.php`, `app/Services/Dashboard/DashboardMetricsService.php`
- Modify: `resources/views/components/einschlag/avatar.blade.php`, `resources/views/components/fanfiction-comment.blade.php`, `resources/views/teams/create-team-form.blade.php`, `resources/views/profile/update-profile-information-form.blade.php`, `resources/views/profile/view.blade.php`
- Test: `tests/Feature/UpdateProfileInformationFormTest.php`, neu `tests/Feature/ProfilePhotoVariantDisplayTest.php`

**Interfaces:**
- Consumes: `UploadImageVariants`, `UploadImageType::ProfilePhoto`, `ImageVariant`, Trait `CreatesUploadImages`
- Produces: `User::profilePhotoVariantUrl(ImageVariant $variant): string`. Ohne Foto liefert die Methode wie bisher `profile_photo_url` (Initialenbild).

| Stelle | Fassung |
|---|---|
| Avatar-Komponente (Kopfleiste, Seitenleiste, Mitgliederliste, Kassenbuch, Teams), Fanfiction-Kommentar, Team-Formular, Dashboard-Rangliste | `Small` |
| Profilformular (80 px), Profilseite (144 px) | `Medium` |
| Vergrößerung auf der Profilseite | `Large` |

- [ ] **Step 1:** Tests schreiben:
  - `profile photo upload stores small variants next to the original` und beim Ersetzen verschwinden Original und alle Fassungen des alten Fotos.
  - `failed profile update rolls back photo replacement` bleibt unverändert bestehen: Nach dem Fehler liegt nur das alte Foto im Verzeichnis.
  - `unreadable profile photo is rejected at the photo field`: `brokenJpeg()` ergibt `assertHasErrors('photo')`, Profil und altes Foto bleiben unverändert, keine neue Datei bleibt liegen.
  - `deleting the profile photo removes every variant`, einmal über `deleteProfilePhoto` und einmal über `DeleteUser`.
  - `navigation loads the small profile photo`: Auf `/dashboard` enden alle `.mx-avatar img` des angemeldeten Mitglieds auf `-small.webp`. Ohne Fassung zeigen sie das Original.
- [ ] **Step 2:** Beide Testdateien ausführen – erwartet: die neuen Tests schlagen fehl.
- [ ] **Step 3:** `UpdateUserProfileInformation::update()` erzeugt die Fassungen direkt nach `storePublicly()` und vor der Transaktion. `UploadImageException` wird nach dem Aufräumen zu `ValidationException::withMessages(['photo' => $e->getMessage()])` mit Fehlerbeutel `updateProfileInformation`. `deleteStoredProfilePhoto()` löscht über den Dienst.
- [ ] **Step 4:** `User::deleteProfilePhoto()` überschreiben: Trait-Methode per Alias aufrufen, danach die Fassungen des vorherigen Pfads löschen.
- [ ] **Step 5:** Ansichten laut Tabelle umstellen. In `DashboardMetricsService::topUsers()` bleibt der Schlüssel `profile_photo_url` erhalten, weil Einträge der alten Version noch bis zu zehn Minuten im Cache liegen. Nur der Wert wechselt auf `Small`.
- [ ] **Step 6:** Testdateien erneut ausführen – erwartet: grün. Commit.

### Task 4: AG-Logos

**Files:**
- Modify: `app/Http/Controllers/ArbeitsgruppenController.php`, `app/Models/Team.php`, `resources/views/pages/arbeitsgruppen.blade.php`, `resources/views/pages/arbeitsgruppen-kontakt.blade.php`
- Test: `tests/Feature/ArbeitsgruppenControllerTest.php`, `tests/Feature/ArbeitsgruppenPageTest.php`

**Interfaces:**
- Consumes: `UploadImageVariants`, `UploadImageType::TeamLogo`, `ImageVariant::Medium`
- Produces: `Team::logoUrl(): ?string` = `asset('storage/'.$aufgelösterPfad)`, `null` ohne Logo

- [ ] **Step 1:** Tests schreiben: Anlegen und Bearbeiten mit `UploadedFile::fake()->image('logo.png', 1600, 1200)` erzeugt `-medium.webp` mit 640 × 480. `/arbeitsgruppen` und die Kontaktseite zeigen diese Datei. `brokenJpeg()` ergibt `assertSessionHasErrors('logo')`, legt keine AG an, ändert beim Bearbeiten nichts und hinterlässt keine Datei. Der bestehende Test ohne vorhandene Datei erwartet weiter die Original-URL.
- [ ] **Step 2:** Beide Testdateien ausführen – erwartet: die neuen Tests schlagen fehl.
- [ ] **Step 3:** `store()` und `update()` nutzen eine gemeinsame private Methode `storeLogo(ArbeitsgruppeRequest $request): ?string`. Beide Ansichten verwenden `logoUrl()`. SVG-Logos aus dem Playwright-Seeder haben keine Fassung und zeigen weiter das Original.
- [ ] **Step 4:** Testdateien erneut ausführen – erwartet: grün. Commit.

### Task 5: Fanfiction-Bilder

**Files:**
- Create: `app/Livewire/Concerns/StoresFanfictionPhotos.php`
- Modify: `app/Livewire/FanfictionCreate.php`, `app/Livewire/FanfictionEdit.php`, `app/Http/Controllers/FanfictionAdminController.php`, `app/Models/Fanfiction.php`
- Modify: `resources/views/fanfiction/{public-index,index,show}.blade.php`, `resources/views/livewire/fanfiction-edit.blade.php`
- Test: `tests/Feature/FanfictionAdminControllerTest.php`, `tests/Feature/FanfictionControllerTest.php`

**Interfaces:**
- Consumes: `UploadImageVariants`, `UploadImageType::Fanfiction`, `ImageVariant`
- Produces: `Fanfiction::photoUrl(string $path, ImageVariant $variant): string` (statisch), `Fanfiction::forgetFormattedContent(): void`
- Trait: `storeFanfictionPhotos(array $photos, string $errorField): array` ersetzt die beiden gleichen `uploadPhotos()`-Methoden

- [ ] **Step 1:** Tests schreiben:
  - `fanfiction photos get small and large variants` beim Anlegen und beim Bearbeiten.
  - `public teaser shows the small variant` auf `/fanfiction-teaser`.
  - `story text uses the large variant` für `[bild:1]`. Kacheln in `show` und `index` nutzen `Small`, ihr Link öffnet weiter das Original.
  - `unreadable photo is rejected and earlier uploads are removed`: ein gültiges und ein defektes Bild ergeben `assertHasErrors('photos')`, keine Fanfiction und keine Datei. Die Meldung nennt den Dateinamen.
  - `rejected upload keeps photos marked for removal`: Im Bearbeiten-Formular ein vorhandenes Bild zum Entfernen markieren und zugleich `brokenJpeg()` hochladen. Erwartet: `assertHasErrors('newPhotos')`, das vorhandene Bild liegt noch auf dem Server und in der Datenbank.
  - `removing a photo or deleting the fanfiction removes every variant`.
- [ ] **Step 2:** Beide Testdateien ausführen – erwartet: die neuen Tests schlagen fehl.
- [ ] **Step 3:** Umsetzen. In `FanfictionEdit::save()` zuerst hochladen, dann `update()`, erst danach entfernte Bilder löschen. Heute wird vor dem Upload gelöscht, was mit der neuen Ablehnung Bilder kosten würde. Die Vorschau im Anlegen-Formular nutzt weiter temporäre URLs.
- [ ] **Step 4:** Testdateien und `tests/Feature/FanfictionPreviewTest.php` ausführen – erwartet: grün. Commit.

### Task 6: Vorhandene Uploads und Deployment

**Files:**
- Create: `app/Console/Commands/CreateUploadImageVariants.php`
- Modify: `.github/workflows/deploy.yml`, `deploy/nginx/laravel.conf`, `README.md`
- Test: neu `tests/Feature/CreateUploadImageVariantsCommandTest.php`, `tests/Node/deployment-helper.test.mjs`, neu `tests/Unit/NginxStorageCacheTest.php`

**Interfaces:**
- Consumes: `UploadImageVariants::isComplete()/create()`, `Fanfiction::forgetFormattedContent()`
- Produces: `php artisan images:create-variants {--dry-run}`

- [ ] **Step 1:** Tests für den Befehl:
  - `existing uploads get their variants once`: je ein Profilfoto, AG-Logo und eine Fanfiction ohne Fassungen. Nach dem Lauf sind alle vollständig, die Originale unverändert. Ein zweiter Lauf schreibt nichts neu.
  - `one broken upload does not stop the others`: Reihenfolge defekt, SVG, fehlende Datei, gültig. Das gültige Bild ist fertig. SVG und fehlende Datei zählen als „übersprungen“, das defekte als „fehlgeschlagen“, Rückgabewert `1`. Die Ausgabe nennt Typ, ID und Pfad, keine Namen.
  - `dry run changes nothing`.
  - `cached stories switch to the new variant`: `formatted_content` vor dem Lauf abrufen (zeigt das Original), danach zeigt es `-large.webp`.
- [ ] **Step 2:** Ausführen – erwartet: Fehlschlag. Danach den Befehl umsetzen: `User`, `Team` und `Fanfiction` mit gesetztem Bildpfad per `lazyById(100)`, Abschlusstabelle „erstellt, vollständig, übersprungen, fehlgeschlagen“. Erneut ausführen – erwartet: grün.
- [ ] **Step 3:** Node-Tests mit dem vorhandenen `runWorkflow()` ergänzen: Der Aufruf `exec -u www-data … php artisan images:create-variants` kommt nach `php artisan up`. Meldet er einen Fehler, endet das Deployment trotzdem mit Status 0 und einer Warnung. Die Docker-Attrappe `tests/Node/fixtures/deployment-docker.mjs` bekommt dafür einen Fehlerschalter.
- [ ] **Step 4:** `npm run test:deployment` – erwartet: die neuen Tests schlagen fehl. Dann in `deploy.yml` direkt nach `trap - EXIT INT TERM` einfügen:

```bash
# Existing uploads keep showing their originals until this finishes, so it
# runs after maintenance ends and never fails an otherwise good release.
echo "=== Creating missing image variants ==="
if ! timeout 600 docker exec -u www-data "$APP_CONTAINER" php artisan images:create-variants --no-ansi; then
  echo "⚠️ Some image variants are missing; originals stay in use until the next run"
fi
```

- [ ] **Step 5:** Nginx: `tests/Unit/NginxStorageCacheTest.php` erwartet einen Block `location ~* ^/storage/.+\.webp$` mit `expires 1y`, `Cache-Control "public, immutable"` und `try_files $uri =404`. Block ergänzen. Ohne ihn verlieren die Profilfotos den langen Browser-Cache, den JPG und PNG heute haben. Die Einschränkung auf `/storage/` lässt von Laravel ausgelieferte WebP-Dateien unberührt.
- [ ] **Step 6:** README im Abschnitt „Deployment“: neuer Punkt „Hochgeladene Bilder“ mit Fassungen, Befehl, Verhalten bei Fehlern und dem Hinweis, dass `deploy/nginx/laravel.conf` auf beiden Servern von Hand zu ersetzen ist.
- [ ] **Step 7:** Alle drei Testdateien erneut ausführen – erwartet: grün. Commit.

### Task 7: Fotogalerie

**Files:**
- Modify: `app/Services/NextcloudGalleryService.php`, `app/Http/Controllers/PhotoGalleryController.php`, `resources/views/pages/fotogalerie.blade.php`
- Test: `tests/Feature/PhotoGalleryControllerTest.php`, `tests/Feature/PhotoGalleryPageTest.php`

**Interfaces – Produces:**
- `NextcloudGalleryService::previewUrl(string $photoUrl, int $size): ?string`, `null` bei einer URL außerhalb von `/public.php/dav/files/{token}/`
- Ansichtsdaten `photos[Jahr]`: `list<array{thumbnail: string, large: string, original: ?string}>`. Platzhalter nutzen dieselbe Daten-URL für `thumbnail` und `large`, `original` ist `null`.

URL-Muster, geprüft an 20 von 20 Bildern der drei Freigaben:
`https://<host>/index.php/apps/files_sharing/publicpreview/<token>?file=%2F<name>&x=<größe>&y=<größe>&a=true`

- [ ] **Step 1:** Tests schreiben und die vorhandenen Erwartungen auf die neue Struktur umstellen:
  - `preview urls encode umlauts, spaces and ampersands`: `…/files/abc/Ordner/K%C3%B6ln%20%26%20Bonn.jpg` ergibt `file=%2FOrdner%2FK%C3%B6ln%20%26%20Bonn.jpg` und Token `abc`.
  - `gallery uses previews instead of originals`: Jedes `.thumbnail` hat `x=256` im `src`, `x=1024` in `data-large` und das Original in `data-original`. Das Hauptbild hat `x=1024`. Kein `src` auf der Seite enthält `/public.php/dav/files/`.
  - `download link points to the original` und fehlt bei Platzhaltern.
- [ ] **Step 2:** Beide Testdateien ausführen – erwartet: Fehlschlag.
- [ ] **Step 3:** Umsetzen. `updateMainImage()` setzt das Hauptbild aus `dataset.large` und den Link „Original herunterladen“ (`data-testid="gallery-original-link"`) aus `dataset.original`. Er wird ausgeblendet, wenn kein Original vorhanden ist. `x-on:error` ersetzt eine fehlgeschlagene Vorschau genau einmal durch das Original. Das Zwischenspeichern der Dateiliste bleibt unverändert.
- [ ] **Step 4:** Testdateien erneut ausführen – erwartet: grün. Commit.

### Task 8: Gesamtprüfung und Pull Request

- [ ] **Step 1:** Unabhängige Prüfungen gleichzeitig starten: `composer test` (lokal im Dauercontainer mit `--parallel --processes=6`), `npm run test`, `npm run test:deployment`, `composer test:types`, `composer test:rector`, `vendor/bin/pint --test`. Danach die E2E-Dateien `ehrenmitglieder`, `arbeitsgruppen`, `fanfiction` und `navigation-profile-menu` in Chromium.
- [ ] **Step 2:** Im Docker-Entwicklungsstack ein Hochkant-Handyfoto als Profilfoto hochladen und Kopfleiste, Profilseite, Vergrößerung und Galerie in hellem und dunklem Design ansehen.
- [ ] **Step 3:** Pull Request „Fix: Bilder verkleinert ausliefern“ mit `Closes #950`, Vorher-/Nachher-Größen und den Serverschritten aus dem nächsten Abschnitt.

---

## Vorhandene Uploads auf den Servern

| | Testserver | Produktivserver |
|---|---|---|
| Auslöser | Merge auf `main` | veröffentlichtes Release |
| Container | `maddrax-test-app` | `maddrax-app` |
| Stack-Verzeichnis | `/opt/stacks/omxfc-test` | `/opt/stacks/omxfc` |

1. **Automatisch:** Das Deployment erzeugt nach dem Ende der Wartung alle fehlenden Fassungen. Lokal gemessen sind es rund 3 Sekunden je 12-Megapixel-Foto. Bis dahin zeigt die Website die Originale. Nach zehn Minuten geht das Deployment weiter, der Befehl arbeitet im Container zu Ende.
2. **Von Hand, einmal je Server:** `deploy/nginx/laravel.conf` ins Stack-Verzeichnis kopieren, `nginx -t` im Nginx-Container ausführen und Nginx neu laden. Ohne diesen Schritt sind die Bilder klein, aber ohne langen Browser-Cache.
3. **Kontrolle:** `docker exec -u www-data <container> php artisan images:create-variants --dry-run` meldet 0 fehlende Fassungen. Fehlgeschlagene Dateien stehen mit ID im Deployment-Protokoll. Das betroffene Mitglied lädt sie neu hoch.
4. **Rollback:** Datenbank und Originale bleiben unverändert, eine ältere Version funktioniert sofort wieder. Übrige `-small`, `-medium` und `-large`-Dateien stören nicht.

Die Produktion wird erst nach der Kontrolle auf dem Testserver veröffentlicht.

## Abdeckung der Akzeptanzkriterien

| Kriterium | Aufgabe | Nachweis |
|---|---|---|
| Kein Bild auf `/ehrenmitglieder` ist größer als 200 KB | 1 | Test prüft jede Datei, erwartet werden höchstens rund 95 KB |
| Das Profilfoto in der Kopfleiste lädt als kleine Variante | 2, 3 | Test auf `-small.webp` (128 × 128) |
| Die Vorschaubilder der Fotogalerie sind verkleinert | 7 | Test auf `x=256`, gemessen höchstens 16 KB |
| Bereits hochgeladene Bilder sind berücksichtigt | 6 | Befehl, Deployment-Test und Kontrolle auf beiden Servern |

## Nicht enthalten

- Fotos der Romantauschbörse haben dieselbe Ursache, stehen aber nicht im Issue. Der neue Dienst passt dafür.
- Ersetzte AG-Logos werden wie bisher nicht gelöscht.
