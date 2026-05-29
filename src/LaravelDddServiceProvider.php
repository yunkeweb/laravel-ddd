<?php

declare(strict_types=1);

namespace Yunkeweb\LaravelDdd;

use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;
use Yunkeweb\LaravelDdd\Commands\InstallCommand;
use Yunkeweb\LaravelDdd\Commands\MakeActionCommand;
use Yunkeweb\LaravelDdd\Commands\MakeArchitectureTestCommand;
use Yunkeweb\LaravelDdd\Commands\MakeControllerCommand;
use Yunkeweb\LaravelDdd\Commands\MakeModuleCommand;
use Yunkeweb\LaravelDdd\Commands\MakeRepositoryCommand;

class LaravelDddServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('laravel-ddd')
            ->hasConfigFile()
            ->hasCommands([
                InstallCommand::class,
                MakeModuleCommand::class,
                MakeActionCommand::class,
                MakeRepositoryCommand::class,
                MakeControllerCommand::class,
                MakeArchitectureTestCommand::class,
            ]);
    }

    public function packageBooted(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__.'/../stubs' => base_path('stubs/vendor/laravel-ddd'),
        ], 'ddd-stubs');
    }
}
