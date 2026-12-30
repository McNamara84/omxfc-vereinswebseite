<?php

namespace Tests;

use Illuminate\Console\Application as ArtisanApplication;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Illuminate\Testing\TestView;
use Livewire\Component;
use Livewire\Features\SupportDisablingBackButtonCache\SupportDisablingBackButtonCache;
use PHPUnit\Framework\Assert;

abstract class TestCase extends BaseTestCase
{
    // RefreshDatabase seeds once when the process builds its schema. Each test
    // rolls back to these same fixtures instead of rebuilding them in setUp().
    protected $seed = true;

    private static bool $bladeIconsManifestReady = false;

    /**
     * Default coordinates used for stubbed Nominatim responses (Munich).
     */
    protected const DEFAULT_LAT = '48.0';

    protected const DEFAULT_LON = '11.0';

    public function createApplication()
    {
        ArtisanApplication::forgetBootstrappers();

        $application = parent::createApplication();
        $connection = (string) $application['config']->get(
            'database.default'
        );
        $database = (string) $application['config']->get(
            "database.connections.{$connection}.database"
        );

        if (
            getenv('APP_ENV') === 'testing'
            && in_array($connection, ['mysql', 'mariadb'], true)
            && ! preg_match('/(?:^|_)test(?:_|$)/', $database)
        ) {
            throw new \RuntimeException(sprintf(
                'Unsichere Testdatenbank verweigert: Verbindung %s zeigt auf %s. '
                .'MariaDB-Tests duerfen nur eine Datenbank mit _test im Namen verwenden.',
                $connection,
                $database
            ));
        }

        // Install the network stub before RefreshDatabase invokes the seeder.
        // A seeder may create a user whose observer resolves coordinates.
        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::response([[
                'lat' => self::DEFAULT_LAT,
                'lon' => self::DEFAULT_LON,
            ]], 200),
        ]);

        return $application;
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->registerLivewireAssertions();
        $this->withoutMiddleware(PreventRequestForgery::class);

        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        config(['logging.default' => 'null']);
        config(['app.testing_skip_vite_assets' => true]);

        $this->ensureBladeIconsManifest();

        // Livewire merkt sich statisch, dass die nächste Antwort nicht gecacht werden darf.
        // Ein Komponententest ohne HTTP-Antwort würde sonst die Cache-Control-Header des
        // folgenden Tests im selben Prozess überschreiben.
        SupportDisablingBackButtonCache::$disableBackButtonCache = false;

        // Cache leeren, um sicherzustellen, dass Tests isoliert laufen
        Cache::flush();

        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::response([[
                'lat' => self::DEFAULT_LAT,
                'lon' => self::DEFAULT_LON,
            ]], 200),
        ]);

    }

    private function ensureBladeIconsManifest(): void
    {
        if (self::$bladeIconsManifestReady) {
            return;
        }

        $manifestPath = app()->bootstrapPath('cache/blade-icons.php');

        if (! is_file($manifestPath)) {
            $exitCode = Artisan::call('icons:cache');

            clearstatcache(true, $manifestPath);

            if ($exitCode !== 0 || ! is_file($manifestPath)) {
                throw new \RuntimeException(sprintf(
                    'Blade-Icons-Manifest konnte nicht erzeugt werden (icons:cache exit code %d). %s',
                    $exitCode,
                    trim(Artisan::output())
                ));
            }
        }

        self::$bladeIconsManifestReady = true;
    }

    private function registerLivewireAssertions(): void
    {
        if (! TestResponse::hasMacro('assertSeeLivewire')) {
            TestResponse::macro('assertSeeLivewire', function ($component) {
                if (is_subclass_of($component, Component::class)) {
                    $component = app('livewire.factory')->resolveComponentName($component);
                }

                $escapedComponentName = trim(htmlspecialchars(json_encode(['name' => $component])), '{}');

                Assert::assertStringContainsString(
                    $escapedComponentName,
                    $this->getContent(),
                    'Cannot find Livewire component ['.$component.'] rendered on page.'
                );

                return $this;
            });
        }

        if (class_exists(TestView::class) && ! TestView::hasMacro('assertSeeLivewire')) {
            TestView::macro('assertSeeLivewire', function ($component) {
                if (is_subclass_of($component, Component::class)) {
                    $component = app('livewire.factory')->resolveComponentName($component);
                }

                $escapedComponentName = trim(htmlspecialchars(json_encode(['name' => $component])), '{}');

                Assert::assertStringContainsString(
                    $escapedComponentName,
                    $this->rendered,
                    'Cannot find Livewire component ['.$component.'] rendered on page.'
                );

                return $this;
            });
        }
    }
}
