<?php

declare(strict_types=1);

namespace Yunkeweb\LaravelDdd\Support;

use Illuminate\Filesystem\Filesystem;

final readonly class StubRenderer
{
    public function __construct(
        private Filesystem $files,
    ) {}

    /**
     * @param  array<string, string>  $replacements
     */
    public function render(string $stub, array $replacements): string
    {
        $contents = $this->files->get($stub);

        foreach ($replacements as $key => $value) {
            $contents = str_replace('{{ '.$key.' }}', $value, $contents);
        }

        return $contents;
    }

    /**
     * @param  array<string, string>  $replacements
     */
    public function write(string $stub, string $target, array $replacements, bool $force = false): bool
    {
        if ($this->files->exists($target) && ! $force) {
            return false;
        }

        $this->files->ensureDirectoryExists(dirname($target));
        $this->files->put($target, $this->render($stub, $replacements));

        return true;
    }
}
