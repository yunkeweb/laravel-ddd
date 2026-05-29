<?php

use Illuminate\Support\Composer;
use Illuminate\Support\Facades\File;
use Yunkeweb\LaravelDdd\LaravelDddServiceProvider;
use Yunkeweb\LaravelDdd\Support\OptionalPackages;
use Yunkeweb\LaravelDdd\Tests\Support\FakeComposer;

beforeEach(function () {
    $this->composerJson = File::exists(base_path('composer.json'))
        ? File::get(base_path('composer.json'))
        : null;

    $this->composer = new FakeComposer;
    $this->app->instance(Composer::class, $this->composer);
});

it('installs config, stubs, and psr-4 autoloading', function () {
    File::put(base_path('composer.json'), json_encode([
        'autoload' => [
            'psr-4' => [
                'App\\' => 'app/',
            ],
        ],
    ], JSON_THROW_ON_ERROR));

    $this->artisan('ddd:install')
        ->assertSuccessful();

    $composer = json_decode(File::get(base_path('composer.json')), true, flags: JSON_THROW_ON_ERROR);

    expect(base_path('config/ddd.php'))->toBeFile()
        ->and(base_path('stubs/vendor/laravel-ddd/action.stub'))->toBeFile()
        ->and($composer['autoload']['psr-4']['Src\\'])->toBe('src/')
        ->and($this->composer->dumpAutoloadsCalled)->toBe(1);
});

it('registers the package config for publishing', function () {
    $paths = LaravelDddServiceProvider::pathsToPublish(LaravelDddServiceProvider::class, 'ddd-config');

    expect($paths)->toHaveCount(1)
        ->and(realpath((string) array_key_first($paths)))->toBe(realpath(dirname(__DIR__).'/config/ddd.php'))
        ->and(array_values($paths))->toBe([config_path('ddd.php')]);
});

it('can install without publishing stubs or changing autoloading', function () {
    File::put(base_path('composer.json'), json_encode([
        'autoload' => [
            'psr-4' => [
                'App\\' => 'app/',
            ],
        ],
    ], JSON_THROW_ON_ERROR));

    $this->artisan('ddd:install', ['--no-stubs' => true, '--no-autoload' => true])
        ->assertSuccessful();

    $composer = json_decode(File::get(base_path('composer.json')), true, flags: JSON_THROW_ON_ERROR);

    expect(base_path('config/ddd.php'))->toBeFile()
        ->and(base_path('stubs/vendor/laravel-ddd/action.stub'))->not->toBeFile()
        ->and($composer['autoload']['psr-4'])->not->toHaveKey('Src\\')
        ->and($this->composer->dumpAutoloadsCalled)->toBe(0);
});

it('creates a module structure with an infrastructure provider', function () {
    $this->artisan('ddd:module', ['module' => 'Billing'])
        ->assertSuccessful();

    expect(base_path('src/Billing/Domain'))->toBeDirectory()
        ->and(base_path('src/Billing/Application/Actions'))->toBeDirectory()
        ->and(base_path('src/Billing/Infrastructure/Providers'))->toBeDirectory()
        ->and(base_path('src/Billing/Infrastructure/Providers/BillingServiceProvider.php'))->toBeFile()
        ->and(base_path('src/Billing/Presentation/Http/Controllers'))->toBeDirectory();
});

it('creates an action and avoids duplicate data suffixes', function () {
    $this->artisan('ddd:action', ['module' => 'Billing', 'name' => 'CreateInvoiceData'])
        ->assertSuccessful();

    expect(base_path('src/Billing/Application/Actions/CreateInvoiceData.php'))->toBeFile()
        ->and(base_path('src/Billing/Application/Data/CreateInvoiceData.php'))->toBeFile()
        ->and(base_path('src/Billing/Application/Data/CreateInvoiceDataData.php'))->not->toBeFile();
});

it('rejects spatie data objects when laravel data is not installed', function () {
    $this->artisan('ddd:action', ['module' => 'Billing', 'name' => 'CreateInvoice', '--dto' => 'spatie'])
        ->expectsOutputToContain('spatie/laravel-data')
        ->assertFailed();

    expect(base_path('src/Billing/Application/Data/CreateInvoiceData.php'))->not->toBeFile()
        ->and(base_path('src/Billing/Application/Actions/CreateInvoice.php'))->not->toBeFile();
});

it('can create a spatie data object when laravel data is installed', function () {
    $packages = Mockery::mock(OptionalPackages::class);
    $packages->shouldReceive('hasLaravelData')->once()->andReturnTrue();
    $this->app->instance(OptionalPackages::class, $packages);

    $this->artisan('ddd:action', ['module' => 'Billing', 'name' => 'CreateInvoice', '--dto' => 'spatie'])
        ->assertSuccessful();

    expect(File::get(base_path('src/Billing/Application/Data/CreateInvoiceData.php')))
        ->toContain('use Spatie\LaravelData\Data;')
        ->toContain('extends Data');
});

it('rejects unknown dto styles', function () {
    $this->artisan('ddd:action', ['module' => 'Billing', 'name' => 'CreateInvoice', '--dto' => 'unknown'])
        ->assertFailed();
});

it('rejects command arguments that cannot become valid php class names', function (string $command, array $arguments) {
    $this->artisan($command, $arguments)
        ->assertFailed();
})->with([
    'invalid module' => ['ddd:module', ['module' => '123']],
    'invalid action' => ['ddd:action', ['module' => 'Billing', 'name' => '***']],
    'invalid controller' => ['ddd:controller', ['module' => 'Billing', 'name' => 'class']],
    'invalid repository' => ['ddd:repository', ['module' => 'Billing', 'name' => 'Repository']],
]);

it('rejects unsafe ddd path configuration before writing files', function () {
    config()->set('ddd.root_path', '../outside');

    $this->artisan('ddd:module', ['module' => 'Billing'])
        ->assertFailed();

    expect(base_path('../outside'))->not->toBeDirectory();
});

it('rejects invalid namespace configuration before writing files', function () {
    config()->set('ddd.root_namespace', '123\\Billing');

    $this->artisan('ddd:architecture-test')
        ->assertFailed();

    expect(base_path('tests/Unit/ArchitectureBoundaryTest.php'))->not->toBeFile();
});

it('rejects unsafe configured layer paths', function () {
    config()->set('ddd.layers', ['Domain', '../Outside']);

    $this->artisan('ddd:module', ['module' => 'Billing'])
        ->assertFailed();

    expect(base_path('src/Billing'))->not->toBeDirectory();
});

it('creates repository contract, implementation, and provider binding', function () {
    $this->artisan('ddd:repository', ['module' => 'Billing', 'name' => 'InvoiceRepository'])
        ->assertSuccessful();

    $provider = File::get(base_path('src/Billing/Infrastructure/Providers/BillingServiceProvider.php'));

    expect(base_path('src/Billing/Domain/Contracts/InvoiceRepository.php'))->toBeFile()
        ->and(base_path('src/Billing/Infrastructure/Persistence/Eloquent/Repositories/EloquentInvoiceRepository.php'))->toBeFile()
        ->and($provider)->toContain('use Src\Billing\Domain\Contracts\InvoiceRepository;')
        ->and($provider)->toContain('use Src\Billing\Infrastructure\Persistence\Eloquent\Repositories\EloquentInvoiceRepository;')
        ->and($provider)->toContain('$this->app->bind(InvoiceRepository::class, EloquentInvoiceRepository::class);')
        ->and(base_path('src/Billing/Domain/Contracts/InvoiceRepositoryRepository.php'))->not->toBeFile();
});

it('adds repository bindings inside register without replacing unrelated comments', function () {
    $provider = base_path('src/Billing/Infrastructure/Providers/BillingServiceProvider.php');

    File::ensureDirectoryExists(dirname($provider));
    File::put($provider, <<<'PHP'
<?php

declare(strict_types=1);

namespace Src\Billing\Infrastructure\Providers;

use Illuminate\Support\ServiceProvider;

final class BillingServiceProvider extends ServiceProvider
{
        // This comment must remain outside register.

    public function register(): void
    {
        //
    }
}
PHP);

    $this->artisan('ddd:repository', ['module' => 'Billing', 'name' => 'Invoice'])
        ->assertSuccessful();

    $provider = File::get($provider);

    expect($provider)->toContain('        // This comment must remain outside register.')
        ->and($provider)->toContain('    public function register(): void'.PHP_EOL.'    {'.PHP_EOL.'        $this->app->bind(InvoiceRepository::class, EloquentInvoiceRepository::class);'.PHP_EOL.'    }');
});

it('can create repository files without adding provider binding', function () {
    $this->artisan('ddd:repository', ['module' => 'Billing', 'name' => 'Invoice', '--no-bind' => true])
        ->assertSuccessful();

    expect(base_path('src/Billing/Infrastructure/Providers/BillingServiceProvider.php'))->not->toBeFile();
});

afterEach(function () {
    File::deleteDirectory(base_path('tests/Unit'));
    File::deleteDirectory(base_path('src/Billing'));
    File::deleteDirectory(base_path('stubs/vendor'));

    if ($this->composerJson === null) {
        File::delete(base_path('composer.json'));

        return;
    }

    File::put(base_path('composer.json'), $this->composerJson);
});
