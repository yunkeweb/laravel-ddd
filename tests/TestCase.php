<?php

declare(strict_types=1);

namespace Yunkeweb\LaravelDdd\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use Yunkeweb\LaravelDdd\LaravelDddServiceProvider;

class TestCase extends Orchestra
{
    public static function applicationBasePath(): string
    {
        return dirname(__DIR__);
    }

    /**
     * @return list<class-string>
     */
    protected function getPackageProviders($app)
    {
        return [
            LaravelDddServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        config()->set('database.default', 'testing');
    }
}
