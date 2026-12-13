<?php

declare(strict_types=1);

use Composer\InstalledVersions;
use Illuminate\Filesystem\Filesystem;

if (getenv('COMPOSER_DEV_MODE') === '0') {
    return;
}

require dirname(__DIR__, 2).'/vendor/autoload.php';

$package = 'pestphp/pest-plugin-browser';
if (! InstalledVersions::isInstalled($package) || InstalledVersions::getPrettyVersion($package) !== 'v5.3.0') {
    return;
}

$path = InstalledVersions::getInstallPath($package).'/src/Playwright/Servers/PlaywrightNpmServer.php';
$source = file_get_contents($path);
if ($source === false) {
    throw new RuntimeException('Cannot read the installed Pest Browser server.');
}

// Playwright 1.66 stops its server when stdin closes.
$keepInputOpen = '        $this->systemProcess->setInput(new \Symfony\Component\Process\InputStream());';
if (str_contains($source, $keepInputOpen)) {
    return;
}

$start = '        $this->systemProcess->start();';
$newline = str_contains($source, "\r\n") ? "\r\n" : "\n";
$patched = str_replace($start, $keepInputOpen.$newline.$start, $source, $replacements);
if ($replacements !== 1) {
    throw new RuntimeException('Unexpected server startup in Pest Browser 5.3.0.');
}

new Filesystem()->replace($path, $patched);
