<?php

declare(strict_types=1);

namespace Yunkeweb\LaravelDdd\Commands\Concerns;

trait WritesFiles
{
    protected function reportWrite(string $path, bool $written): void
    {
        if ($written) {
            $this->components->info('Created ['.$path.'].');

            return;
        }

        $this->components->warn('Skipped existing ['.$path.']. Use --force to overwrite.');
    }
}
