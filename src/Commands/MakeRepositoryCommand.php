<?php

declare(strict_types=1);

namespace Yunkeweb\LaravelDdd\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Yunkeweb\LaravelDdd\Commands\Concerns\WritesFiles;
use Yunkeweb\LaravelDdd\Support\DddPaths;
use Yunkeweb\LaravelDdd\Support\StubRenderer;

final class MakeRepositoryCommand extends Command
{
    use WritesFiles;

    protected $signature = 'ddd:repository
        {module : The bounded context name}
        {name : The repository subject name}
        {--no-bind : Do not add the interface binding to the module provider}
        {--force : Overwrite existing files}';

    protected $description = 'Create a Domain repository contract and Eloquent implementation.';

    public function handle(StubRenderer $stubs, Filesystem $files): int
    {
        try {
            $module = DddPaths::moduleStudly((string) $this->argument('module'));
            $repository = DddPaths::classStudly((string) $this->argument('name'), 'name argument');
            $namespace = DddPaths::moduleNamespace($module);
            $path = DddPaths::modulePath($module);
        } catch (InvalidArgumentException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $name = Str::replaceEnd('Repository', '', $repository);

        if ($name === '') {
            $this->components->error('The name argument must include a repository subject before the Repository suffix.');

            return self::FAILURE;
        }

        $contract = $name.'Repository';
        $implementation = 'Eloquent'.$contract;
        $force = (bool) $this->option('force');

        $this->reportWrite(
            $path.'/Domain/Contracts/'.$contract.'.php',
            $stubs->write(DddPaths::stubPath('repository-contract.stub'), $path.'/Domain/Contracts/'.$contract.'.php', [
                'namespace' => $namespace,
                'class' => $contract,
            ], $force),
        );

        $this->reportWrite(
            $path.'/Infrastructure/Persistence/Eloquent/Repositories/'.$implementation.'.php',
            $stubs->write(DddPaths::stubPath('eloquent-repository.stub'), $path.'/Infrastructure/Persistence/Eloquent/Repositories/'.$implementation.'.php', [
                'namespace' => $namespace,
                'contract' => $contract,
                'class' => $implementation,
            ], $force),
        );

        if (! $this->option('no-bind')) {
            $this->ensureProviderExists($stubs, $files, $module, $namespace, $path);

            if ($this->addProviderBinding($files, $module, $namespace, $path, $contract, $implementation)) {
                $this->components->info('Bound ['.$contract.'] to ['.$implementation.'] in the module provider.');
            }
        }

        return self::SUCCESS;
    }

    private function ensureProviderExists(StubRenderer $stubs, Filesystem $files, string $module, string $namespace, string $path): void
    {
        $provider = $module.'ServiceProvider';
        $target = $path.'/Infrastructure/Providers/'.$provider.'.php';

        if ($files->exists($target)) {
            return;
        }

        $this->reportWrite($target, $stubs->write(DddPaths::stubPath('provider.stub'), $target, [
            'namespace' => $namespace,
            'class' => $provider,
        ]));
    }

    private function addProviderBinding(
        Filesystem $files,
        string $module,
        string $namespace,
        string $path,
        string $contract,
        string $implementation,
    ): bool {
        $target = $path.'/Infrastructure/Providers/'.$module.'ServiceProvider.php';
        $contents = $files->get($target);

        $contents = $this->addUseStatement($contents, $namespace.'\\Domain\\Contracts\\'.$contract);
        $contents = $this->addUseStatement($contents, $namespace.'\\Infrastructure\\Persistence\\Eloquent\\Repositories\\'.$implementation);

        $binding = '        $this->app->bind('.$contract.'::class, '.$implementation.'::class);';

        if (str_contains($contents, $binding)) {
            return false;
        }

        $contents = $this->addBindingToRegisterMethod($contents, $binding);

        $files->put($target, $contents);

        return true;
    }

    private function addBindingToRegisterMethod(string $contents, string $binding): string
    {
        return preg_replace_callback(
            '/(    public function register\(\): void\s*\{\R)(.*?)(^    \})/ms',
            function (array $matches) use ($binding): string {
                if (str_contains($matches[2], $binding)) {
                    return $matches[0];
                }

                $body = preg_replace(
                    '/^        \/\/\R/m',
                    $binding.PHP_EOL,
                    $matches[2],
                    1,
                    $replacements,
                );

                if ($replacements === 0) {
                    $body = $binding.PHP_EOL.$matches[2];
                }

                return $matches[1].$body.$matches[3];
            },
            $contents,
            1,
        ) ?? $contents;
    }

    private function addUseStatement(string $contents, string $class): string
    {
        $use = 'use '.$class.';';

        if (str_contains($contents, $use)) {
            return $contents;
        }

        $lines = explode(PHP_EOL, $contents);
        $lastUseLine = null;

        foreach ($lines as $index => $line) {
            if (str_starts_with($line, 'use ')) {
                $lastUseLine = $index;
            }
        }

        if ($lastUseLine === null) {
            return $contents;
        }

        array_splice($lines, $lastUseLine + 1, 0, $use);

        $useLines = [];
        $firstUseLine = null;
        $lastUseLine = null;

        foreach ($lines as $index => $line) {
            if (! str_starts_with($line, 'use ')) {
                continue;
            }

            $firstUseLine ??= $index;
            $lastUseLine = $index;
            $useLines[] = $line;
        }

        sort($useLines);

        array_splice($lines, $firstUseLine, $lastUseLine - $firstUseLine + 1, $useLines);

        return implode(PHP_EOL, $lines);
    }
}
