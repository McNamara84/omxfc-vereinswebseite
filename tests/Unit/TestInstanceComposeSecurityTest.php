<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

pest()->extend(TestCase::class);

/**
 * Traefik labels of the test instance, which holds a copy of production data.
 *
 * @return array<string, string>
 */
function testInstanceTraefikLabels(): array
{
    $compose = (string) file_get_contents(dirname(__DIR__, 2).'/deploy/test-instance/compose.yml');
    preg_match_all('/^\s+- (traefik\.[^=\s]+)=(.*)$/m', $compose, $matches, PREG_SET_ORDER);
    $labels = [];
    foreach ($matches as [, $key, $value]) {
        expect($labels)->not->toHaveKey($key);
        $labels[$key] = trim($value);
    }

    return $labels;
}

test('the test instance router requires basic auth and sends noindex', function (): void {
    $labels = testInstanceTraefikLabels();
    expect($labels['traefik.enable'] ?? null)->toBe('true')
        ->and($labels['traefik.http.middlewares.omxfc-test-auth.basicauth.usersfile'] ?? null)->toBe('/auth/omxfc-test.htpasswd')
        ->and($labels['traefik.http.middlewares.omxfc-test-auth.basicauth.removeheader'] ?? null)->toBe('true')
        ->and($labels['traefik.http.middlewares.omxfc-test-noindex.headers.customresponseheaders.X-Robots-Tag'] ?? null)->toBe('noindex, nofollow')
        ->and($labels['traefik.http.routers.omxfc-test.rule'] ?? null)->toBe('Host(`test.maddrax-fanclub.de`)')
        ->and($labels['traefik.http.routers.omxfc-test.entrypoints'] ?? null)->toBe('websecure');
    $middlewares = explode(',', $labels['traefik.http.routers.omxfc-test.middlewares'] ?? '');
    expect($middlewares)->toContain('omxfc-test-auth')
        ->toContain('omxfc-test-noindex')
        ->toContain('sec-headers@file');
});

test('only the exact health check path bypasses basic auth', function (): void {
    $labels = testInstanceTraefikLabels();
    $routers = [];
    foreach (array_keys($labels) as $key) {
        if (preg_match('/^traefik\.http\.routers\.([^.]+)\./', $key, $match) === 1) {
            $routers[$match[1]] = true;
        }
    }
    expect(array_keys($routers))->toEqualCanonicalizing(['omxfc-test', 'omxfc-test-up']);

    $middlewares = explode(',', $labels['traefik.http.routers.omxfc-test-up.middlewares'] ?? '');
    expect($labels['traefik.http.routers.omxfc-test-up.rule'] ?? null)->toBe('Host(`test.maddrax-fanclub.de`) && Path(`/up`)')
        ->and($middlewares)->toContain('omxfc-test-noindex')
        ->not->toContain('omxfc-test-auth')
        // The /up router must not take precedence over its rule-length priority.
        ->and($labels)->not->toHaveKey('traefik.http.routers.omxfc-test-up.priority')
        ->and($labels)->not->toHaveKey('traefik.http.routers.omxfc-test.priority');
});

test('the test instance stays isolated from production names', function (): void {
    $compose = (string) file_get_contents(dirname(__DIR__, 2).'/deploy/test-instance/compose.yml');
    preg_match_all('/^\s+container_name:\s*(\S+)$/m', $compose, $names);
    expect($compose)->toMatch('/^name: maddrax-fanclub-test$/m')
        ->and($names[1])->toHaveCount(6)
        ->and(array_filter($names[1], static fn (string $name): bool => ! str_starts_with($name, 'maddrax-test-')))->toBeEmpty()
        ->and($compose)->not->toContain('Host(`maddrax-fanclub.de`)');
});

test('the stack layout provides every relative bind mount from the repository', function (): void {
    $root = dirname(__DIR__, 2);
    $compose = (string) file_get_contents($root.'/deploy/test-instance/compose.yml');
    preg_match_all('/^\s+- (\.\/[^:\s]+):/m', $compose, $mounts);
    // Relative paths resolve from /opt/stacks/omxfc-test, which mirrors the repository root.
    expect($mounts[1])->toBe(['./deploy/nginx/laravel.conf'])
        ->and(is_file($root.'/deploy/nginx/laravel.conf'))->toBeTrue()
        ->and($compose)->toContain('deploy/nginx/laravel.conf      (Kopie von deploy/nginx/laravel.conf)');
});
