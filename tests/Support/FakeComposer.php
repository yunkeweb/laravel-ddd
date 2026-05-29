<?php

declare(strict_types=1);

namespace Yunkeweb\LaravelDdd\Tests\Support;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Composer;

final class FakeComposer extends Composer
{
    public int $dumpAutoloadsCalled = 0;

    public function __construct()
    {
        parent::__construct(new Filesystem);
    }

    public function dumpAutoloads($extra = '', $composerBinary = null): int
    {
        $this->dumpAutoloadsCalled++;

        return 0;
    }
}
