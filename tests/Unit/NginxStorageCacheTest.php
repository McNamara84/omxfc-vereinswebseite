<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

pest()->extend(TestCase::class);

test('uploaded webp variants are cached as long as other images', function (): void {
    $config = file_get_contents(dirname(__DIR__, 2).'/deploy/nginx/laravel.conf');
    expect(preg_match('/location ~\* \^\/storage\/\.\+\\\\\.webp\$ \{(.*?)\n    \}/s', (string) $config, $matches))->toBe(1);
    expect($matches[1])->toContain('expires 1y;')
        ->toContain('add_header Cache-Control "public, immutable";')
        ->toContain('try_files $uri =404;');
});
