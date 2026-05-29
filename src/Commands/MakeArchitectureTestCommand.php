<?php

declare(strict_types=1);

namespace Yunkeweb\LaravelDdd\Commands;

use Illuminate\Console\Command;
use InvalidArgumentException;
use Yunkeweb\LaravelDdd\Commands\Concerns\WritesFiles;
use Yunkeweb\LaravelDdd\Support\DddPaths;
use Yunkeweb\LaravelDdd\Support\StubRenderer;

final class MakeArchitectureTestCommand extends Command
{
    use WritesFiles;

    protected $signature = 'ddd:architecture-test {--force : Overwrite existing file}';

    protected $description = 'Create Pest architecture tests for DDD boundaries.';

    public function handle(StubRenderer $stubs): int
    {
        $target = base_path('tests/Unit/ArchitectureBoundaryTest.php');

        try {
            $rootNamespace = DddPaths::rootNamespace();
        } catch (InvalidArgumentException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->reportWrite($target, $stubs->write(DddPaths::stubPath('architecture-test.stub'), $target, [
            'rootNamespace' => $rootNamespace,
        ], (bool) $this->option('force')));

        return self::SUCCESS;
    }
}
