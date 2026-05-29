<?php

declare(strict_types=1);

namespace Yunkeweb\LaravelDdd\Support;

use InvalidArgumentException;

final class DddPaths
{
    public static function rootNamespace(): string
    {
        return DddInput::namespace((string) config('ddd.root_namespace', 'Src'), 'ddd.root_namespace');
    }

    public static function rootPath(): string
    {
        return DddInput::relativePath((string) config('ddd.root_path', 'src'), 'ddd.root_path');
    }

    public static function moduleStudly(string $module): string
    {
        return self::classStudly($module, 'module argument');
    }

    public static function classStudly(string $name, string $label): string
    {
        return DddInput::classSegment($name, $label);
    }

    /**
     * @return list<string>
     */
    public static function layers(): array
    {
        $layers = config('ddd.layers', []);

        if (! is_array($layers)) {
            throw new InvalidArgumentException('The ddd.layers config value must be an array of safe relative paths.');
        }

        return array_map(
            fn (mixed $layer): string => DddInput::relativePath((string) $layer, 'ddd.layers'),
            $layers,
        );
    }

    public static function moduleNamespace(string $module): string
    {
        return self::rootNamespace().'\\'.self::moduleStudly($module);
    }

    public static function modulePath(string $module): string
    {
        return base_path(self::rootPath().'/'.self::moduleStudly($module));
    }

    public static function stubPath(string $stub): string
    {
        $published = base_path('stubs/vendor/laravel-ddd/'.$stub);

        if (file_exists($published)) {
            return $published;
        }

        return dirname(__DIR__, 2).'/stubs/'.$stub;
    }
}
