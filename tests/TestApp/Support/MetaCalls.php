<?php
declare(strict_types=1);

namespace TestApp\Support;

/**
 * Records enum method calls for metadata assertions.
 */
class MetaCalls
{
    /**
     * Recorded case names.
     *
     * @var list<string>
     */
    public static array $cases = [];

    /**
     * Record a case name.
     *
     * @param string $case Case name
     * @return void
     */
    public static function record(string $case): void
    {
        static::$cases[] = $case;
    }

    /**
     * Clear recorded case names.
     *
     * @return void
     */
    public static function flush(): void
    {
        static::$cases = [];
    }
}
