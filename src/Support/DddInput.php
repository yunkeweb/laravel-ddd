<?php

declare(strict_types=1);

namespace Yunkeweb\LaravelDdd\Support;

use Illuminate\Support\Str;
use InvalidArgumentException;

final class DddInput
{
    private const PHP_RESERVED_WORDS = [
        '__halt_compiler',
        'abstract',
        'and',
        'array',
        'as',
        'break',
        'callable',
        'case',
        'catch',
        'class',
        'clone',
        'const',
        'continue',
        'declare',
        'default',
        'die',
        'do',
        'echo',
        'else',
        'elseif',
        'empty',
        'enddeclare',
        'endfor',
        'endforeach',
        'endif',
        'endswitch',
        'endwhile',
        'enum',
        'eval',
        'exit',
        'extends',
        'false',
        'final',
        'finally',
        'fn',
        'for',
        'foreach',
        'function',
        'global',
        'goto',
        'if',
        'implements',
        'include',
        'include_once',
        'instanceof',
        'insteadof',
        'interface',
        'isset',
        'list',
        'match',
        'namespace',
        'new',
        'null',
        'or',
        'print',
        'private',
        'protected',
        'public',
        'readonly',
        'require',
        'require_once',
        'return',
        'static',
        'switch',
        'throw',
        'trait',
        'true',
        'try',
        'unset',
        'use',
        'var',
        'while',
        'xor',
        'yield',
    ];

    public static function classSegment(string $value, string $label): string
    {
        $segment = Str::studly($value);

        if (! self::isPhpIdentifier($segment)) {
            throw new InvalidArgumentException('The '.$label.' must resolve to a valid PHP class name segment.');
        }

        return $segment;
    }

    public static function namespace(string $value, string $label): string
    {
        $namespace = trim($value, '\\');

        if ($namespace === '') {
            throw new InvalidArgumentException('The '.$label.' config value must be a valid PHP namespace.');
        }

        foreach (explode('\\', $namespace) as $segment) {
            if (! self::isPhpIdentifier($segment)) {
                throw new InvalidArgumentException('The '.$label.' config value must be a valid PHP namespace.');
            }
        }

        return $namespace;
    }

    public static function relativePath(string $value, string $label): string
    {
        $path = str_replace('\\', '/', $value);

        if (
            $path === ''
            || str_contains($path, "\0")
            || str_starts_with($path, '/')
            || preg_match('/^[A-Za-z]:\//', $path) === 1
        ) {
            throw new InvalidArgumentException('The '.$label.' config value must be a safe relative path.');
        }

        $path = trim($path, '/');
        $segments = explode('/', $path);

        foreach ($segments as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                throw new InvalidArgumentException('The '.$label.' config value must be a safe relative path.');
            }
        }

        return implode('/', $segments);
    }

    private static function isPhpIdentifier(string $segment): bool
    {
        return preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $segment) === 1
            && ! in_array(strtolower($segment), self::PHP_RESERVED_WORDS, true);
    }
}
