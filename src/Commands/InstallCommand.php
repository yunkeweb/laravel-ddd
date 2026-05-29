<?php

declare(strict_types=1);

namespace Yunkeweb\LaravelDdd\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Composer;
use InvalidArgumentException;
use JsonException;
use Yunkeweb\LaravelDdd\Support\DddPaths;

final class InstallCommand extends Command
{
    protected $signature = 'ddd:install
        {--force : Overwrite existing published files}
        {--no-stubs : Do not publish customizable stubs}
        {--no-autoload : Do not update composer.json PSR-4 autoloading}';

    protected $description = 'Install Laravel DDD configuration and Src PSR-4 autoloading.';

    public function handle(Filesystem $files, Composer $composer): int
    {
        $this->publish('ddd-config');

        if (! $this->option('no-stubs')) {
            $this->publish('ddd-stubs');
        }

        if ($this->option('no-autoload')) {
            $this->components->info('Laravel DDD installed.');

            return self::SUCCESS;
        }

        try {
            $rootNamespace = DddPaths::rootNamespace().'\\';
            $rootPath = DddPaths::rootPath().'/';
        } catch (InvalidArgumentException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        try {
            $changed = $this->ensurePsr4Autoload($files, $rootNamespace, $rootPath);
        } catch (JsonException $exception) {
            $this->components->error('Unable to parse composer.json: '.$exception->getMessage());

            return self::FAILURE;
        }

        if ($changed) {
            $composer->dumpAutoloads();
        } else {
            $this->components->info('Composer PSR-4 autoloading already contains ['.$rootNamespace.' => '.$rootPath.'].');
        }

        $this->components->info('Laravel DDD installed.');

        return self::SUCCESS;
    }

    private function publish(string $tag): void
    {
        $this->call('vendor:publish', [
            '--provider' => 'Yunkeweb\\LaravelDdd\\LaravelDddServiceProvider',
            '--tag' => $tag,
            '--force' => $this->option('force'),
        ]);
    }

    /**
     * @throws JsonException
     */
    private function ensurePsr4Autoload(Filesystem $files, string $rootNamespace, string $rootPath): bool
    {
        $composerJson = base_path('composer.json');
        $contents = json_decode($files->get($composerJson), true, flags: JSON_THROW_ON_ERROR);

        if (($contents['autoload']['psr-4'][$rootNamespace] ?? null) === $rootPath) {
            return false;
        }

        $contents['autoload']['psr-4'][$rootNamespace] = $rootPath;

        $files->put(
            $composerJson,
            json_encode($contents, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR).PHP_EOL,
        );

        return true;
    }
}
