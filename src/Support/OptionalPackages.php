<?php

declare(strict_types=1);

namespace Yunkeweb\LaravelDdd\Support;

class OptionalPackages
{
    public function hasLaravelData(): bool
    {
        return class_exists('Spatie\\LaravelData\\Data');
    }
}
