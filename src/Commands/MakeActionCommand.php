<?php

declare(strict_types=1);

namespace Yunkeweb\LaravelDdd\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Yunkeweb\LaravelDdd\Commands\Concerns\WritesFiles;
use Yunkeweb\LaravelDdd\Support\DddPaths;
use Yunkeweb\LaravelDdd\Support\OptionalPackages;
use Yunkeweb\LaravelDdd\Support\StubRenderer;

final class MakeActionCommand extends Command
{
    use WritesFiles;

    protected $signature = 'ddd:action
        {module : The bounded context name}
        {name : The action class name}
        {--dto=plain : DTO style to generate: plain or spatie}
        {--force : Overwrite existing files}';

    protected $description = 'Create an Application action and input DTO.';

    public function handle(StubRenderer $stubs, OptionalPackages $packages): int
    {
        $dto = strtolower((string) $this->option('dto'));

        if (! in_array($dto, ['plain', 'spatie'], true)) {
            $this->components->error('The --dto option must be either [plain] or [spatie].');

            return self::FAILURE;
        }

        if ($dto === 'spatie' && ! $packages->hasLaravelData()) {
            $this->components->error('The --dto=spatie option requires [spatie/laravel-data]. Install it with [composer require spatie/laravel-data].');

            return self::FAILURE;
        }

        try {
            $module = DddPaths::moduleStudly((string) $this->argument('module'));
            $action = DddPaths::classStudly((string) $this->argument('name'), 'name argument');
            $namespace = DddPaths::moduleNamespace($module);
            $path = DddPaths::modulePath($module);
        } catch (InvalidArgumentException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $data = Str::finish(Str::replaceEnd('Data', '', $action), 'Data');
        $force = (bool) $this->option('force');

        $this->reportWrite(
            $path.'/Application/Data/'.$data.'.php',
            $stubs->write(DddPaths::stubPath($dto === 'spatie' ? 'data-spatie.stub' : 'data.stub'), $path.'/Application/Data/'.$data.'.php', [
                'namespace' => $namespace,
                'class' => $data,
            ], $force),
        );

        $this->reportWrite(
            $path.'/Application/Actions/'.$action.'.php',
            $stubs->write(DddPaths::stubPath('action.stub'), $path.'/Application/Actions/'.$action.'.php', [
                'namespace' => $namespace,
                'class' => $action,
                'data' => $data,
            ], $force),
        );

        return self::SUCCESS;
    }
}
