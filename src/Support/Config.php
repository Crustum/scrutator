<?php
declare(strict_types=1);

namespace Crustum\Scrutator\Support;

/**
 * In-memory key/value store for collector settings.
 */
class Config
{
    /**
     * Stored values.
     *
     * @var array<string, mixed>
     */
    protected static array $config = [];

    /**
     * Store a value.
     *
     * @param string $key Key
     * @param mixed $value Value
     * @return void
     */
    public static function set(string $key, mixed $value): void
    {
        static::$config[$key] = $value;
    }

    /**
     * Read a value.
     *
     * @param string $key Key
     * @param mixed $default Default when missing
     * @return mixed
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        return static::$config[$key] ?? $default;
    }
}
