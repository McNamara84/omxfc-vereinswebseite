<?php

declare(strict_types=1);

namespace Tests\Unit;

use Illuminate\Support\Str;
use PHPUnit\Framework\TestCase;

pest()->extend(TestCase::class);

test('uploaded webp variants are cached as long as other images', function (): void {
    $config = file_get_contents(dirname(__DIR__, 2).'/deploy/nginx/laravel.conf');
    $location = Str::match('/location ~\* \^\/storage\/\.\+\\\\\.webp\$ \{(.*?)\n    \}/s', (string) $config);
    expect($location)->toContain('expires 1y;')
        ->toContain('add_header Cache-Control "public, immutable";')
        ->toContain('try_files $uri =404;');
});
