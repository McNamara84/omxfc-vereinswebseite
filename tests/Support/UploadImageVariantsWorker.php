<?php

use App\Enums\UploadImageType;
use App\Services\Images\UploadImageVariants;
use Illuminate\Contracts\Console\Kernel;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

// Eigener Prozess: Nur so gilt das Speicherlimit der Produktion statt dem der Testsuite.
config(['filesystems.disks.public.root' => $argv[1], 'logging.default' => 'stderr']);
app(UploadImageVariants::class)->create('public', $argv[2], UploadImageType::TeamLogo);
