<?php

/**
 * Eingeschränkter Zugang zum Maddraxikon.
 *
 * Gehört in das Hauptverzeichnis des Wikis und wird in der LETZTEN Zeile der
 * LocalSettings.php eingebunden:  require_once __DIR__ . '/zugang.php';
 *
 * aus    Das Wiki ist öffentlich. Nur die Gruppen sind eingerichtet.
 * probe  Gesperrt ist es nur für Browser mit dem geheimen Cookie mxZugangProbe.
 * an     Gesperrt für alle ohne passende Gruppe.
 *
 * Serveradressen und Cookie-Wert stehen außerhalb des Webverzeichnisses, nie in dieser Datei.
 */
if (! defined('MEDIAWIKI')) {
    exit;
}

$mxMode = 'aus'; // aus | probe | an
$mxTmp = dirname(__DIR__).'/tmp/maddraxikon-zugang';

// Gruppen gelten in jedem Modus, damit sie vor der Sperre gefüllt werden können.
foreach (['monatskarte', 'wiki-autor', 'sysop', 'bot', 'staff'] as $mxGroup) {
    foreach (['read', 'edit', 'createpage', 'createtalk', 'upload'] as $mxRight) {
        $wgGroupPermissions[$mxGroup][$mxRight] = true;
    }
}
// Das Dienstkonto der Vereinswebsite vergibt nur diese beiden Gruppen.
$wgGroupPermissions['zugangsdienst']['read'] = true;
$wgAddGroups['zugangsdienst'] = ['monatskarte', 'wiki-autor'];
$wgRemoveGroups['zugangsdienst'] = ['monatskarte', 'wiki-autor'];
$wgLogRestrictions['rights'] = 'userrights'; // Käufe nicht öffentlich protokollieren
$wgRCMaxAge = 100 * 86400; // Autorenprüfung braucht volle 90 Tage

$mxSecret = trim((string) @file_get_contents("$mxTmp/probe-cookie"));
$mxProbe = $mxMode === 'probe' && strlen($mxSecret) >= 32
    && hash_equals($mxSecret, (string) ($_COOKIE['mxZugangProbe'] ?? ''));
$mxTrustedIps = is_file("$mxTmp/vereinswebsite-ips.php") ? require "$mxTmp/vereinswebsite-ips.php" : [];
$mxAddress = @inet_pton($_SERVER['REMOTE_ADDR'] ?? '');
$mxTrusted = $mxAddress !== false && in_array($mxAddress, array_map('inet_pton', $mxTrustedIps), true);
// Liefert nur die Weiterleitung zur Kontoverknüpfung, keine Inhalte.
$mxOAuth = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) === '/rest.php/oauth2/authorize';
// Wartungsskripte müssen alles lesen, auch oeffentliche-seiten.php.
$mxCli = defined('MW_ENTRY_POINT') && MW_ENTRY_POINT === 'cli';

if (($mxMode === 'an' || $mxProbe) && ! $mxTrusted && ! $mxOAuth && ! $mxCli) {
    foreach (['*', 'user'] as $mxGroup) {
        foreach (['read', 'edit', 'createpage', 'createtalk', 'upload'] as $mxRight) {
            $wgGroupPermissions[$mxGroup][$mxRight] = false;
        }
    }
    $wgWhitelistRead = array_merge(
        [
            'Hauptseite', 'Spezial:Anmelden', 'Spezial:Abmelden', 'Spezial:Benutzerkonto anlegen',
            'Spezial:Passwort zurücksetzen', 'Spezial:E-Mail bestätigen', 'Spezial:OAuth',
            'Maddraxikon:Impressum', 'Maddraxikon:Datenschutz', 'Maddraxikon:Über',
        ],
        json_decode((string) @file_get_contents("$mxTmp/oeffentlich.json"), true) ?: []
    );
}
unset($mxSecret);
