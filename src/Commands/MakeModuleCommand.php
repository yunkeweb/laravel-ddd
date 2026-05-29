<?php

declare(strict_types=1);

namespace Yunkeweb\LaravelDdd\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use InvalidArgumentException;
use Yunkeweb\LaravelDdd\Commands\Concerns\WritesFiles;
use Yunkeweb\LaravelDdd\Support\DddPaths;
use Yunkeweb\LaravelDdd\Support\StubRenderer;

final class MakeModuleCommand extends Command
{
    use WritesFiles;

    protected $signature = 'ddd:module
        {module : The bounded context name}
        {--force : Overwrite existing generated files}';

    protected $description = 'Create a Laravel DDD module directory structure.';

    public function handle(Filesystem $files, StubRenderer $stubs): int
    {
        try {
            $module = DddPaths::moduleStudly((string) $this->argument('module'));
            $modulePath = DddPaths::modulePath($module);
            $namespace = DddPaths::moduleNamespace($module);
            $layers = DddPaths::layers();
        } catch (InvalidArgumentException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        foreach ($layers as $layer) {
            $files->ensureDirectoryExists($modulePath.'/'.$layer);
        }

        $files->ensureDirectoryExists($modulePath.'/Domain/Contracts');
        $files->ensureDirectoryExists($modulePath.'/Domain/Models');
        $files->ensureDirectoryExists($modulePath.'/Application/Actions');
        $files->ensureDirectoryExists($modulePath.'/Application/Data');
        $files->ensureDirectoryExists($modulePath.'/Infrastructure/Providers');
        $files->ensureDirectoryExists($modulePath.'/Presentation/Http/Controllers');
        $files->ensureDirectoryExists($modulePath.'/Presentation/Http/Requests');

        $provider = $module.'ServiceProvider';

        $this->reportWrite(
            $modulePath.'/Infrastructure/Providers/'.$provider.'.php',
            $stubs->write(DddPaths::stubPath('provider.stub'), $modulePath.'/Infrastructure/Providers/'.$provider.'.php', [
                'namespace' => $namespace,
                'class' => $provider,
            ], (bool) $this->option('force')),
        );

        $this->components->info('Module ['.$module.'] created.');

        return self::SUCCESS;
    }
}
