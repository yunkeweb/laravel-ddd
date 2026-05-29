<?php

declare(strict_types=1);

namespace Yunkeweb\LaravelDdd\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Yunkeweb\LaravelDdd\Commands\Concerns\WritesFiles;
use Yunkeweb\LaravelDdd\Support\DddPaths;
use Yunkeweb\LaravelDdd\Support\StubRenderer;

final class MakeControllerCommand extends Command
{
    use WritesFiles;

    protected $signature = 'ddd:controller {module} {name} {--force : Overwrite existing files}';

    protected $description = 'Create a Presentation controller and Form Request.';

    public function handle(StubRenderer $stubs): int
    {
        try {
            $module = DddPaths::moduleStudly((string) $this->argument('module'));
            $name = DddPaths::classStudly((string) $this->argument('name'), 'name argument');
            $namespace = DddPaths::moduleNamespace($module);
            $path = DddPaths::modulePath($module);
        } catch (InvalidArgumentException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $controller = Str::finish($name, 'Controller');
        $request = Str::replaceEnd('Controller', 'Request', $controller);
        $force = (bool) $this->option('force');

        $this->reportWrite(
            $path.'/Presentation/Http/Requests/'.$request.'.php',
            $stubs->write(DddPaths::stubPath('form-request.stub'), $path.'/Presentation/Http/Requests/'.$request.'.php', [
                'namespace' => $namespace,
                'class' => $request,
            ], $force),
        );

        $this->reportWrite(
            $path.'/Presentation/Http/Controllers/'.$controller.'.php',
            $stubs->write(DddPaths::stubPath('controller.stub'), $path.'/Presentation/Http/Controllers/'.$controller.'.php', [
                'namespace' => $namespace,
                'class' => $controller,
                'request' => $request,
            ], $force),
        );

        return self::SUCCESS;
    }
}
