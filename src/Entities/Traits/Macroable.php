<?php

declare(strict_types=1);

namespace OWC\Centric\Entities\Traits;

use Closure;
use BadMethodCallException;

/**
 * Macros are registered per class: a macro added to Zaak is not available on Advies.
 */
trait Macroable
{
    /**
     * @var array<class-string, array<string, Closure>>
     */
    protected static array $macros = [];

    public static function macro(string $name, Closure $macro): void
    {
        static::$macros[static::class][$name] = $macro;
    }

    public static function hasMacro(string $name): bool
    {
        return isset(static::$macros[static::class][$name]);
    }

    public static function flushMacros(): void
    {
        static::$macros[static::class] = [];
    }

    /**
     * @param array<mixed> $parameters
     */
    public static function __callStatic(string $method, array $parameters): mixed
    {
        if (! static::hasMacro($method)) {
            throw new BadMethodCallException(sprintf(
                'Method %s::%s does not exist',
                static::class,
                $method
            ));
        }

        $macro = static::$macros[static::class][$method]->bindTo(null, static::class);

        return $macro(...$parameters);
    }

    /**
     * @param array<mixed> $parameters
     */
    public function __call(string $method, array $parameters): mixed
    {
        if (! static::hasMacro($method)) {
            throw new BadMethodCallException(sprintf(
                'Method %s::%s does not exist',
                static::class,
                $method
            ));
        }

        $macro = static::$macros[static::class][$method]->bindTo($this, static::class);

        return $macro(...$parameters);
    }
}
