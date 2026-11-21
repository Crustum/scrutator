<?php
declare(strict_types=1);

namespace Crustum\Scrutator\Component;

use Crustum\Scrutator\Support\EnumMeta;
use Crustum\Scrutator\Trait\HasFilePathTrait;
use UnitEnum;

/**
 * Enum with its cases.
 */
class Enum
{
    use HasFilePathTrait;

    /**
     * Resolved metadata, keyed by case name then by method name.
     *
     * @var array<string, array<string, mixed>>|null
     */
    protected ?array $meta = null;

    /**
     * @param string $name Enum class name
     * @param array<string, int|string|null> $cases Cases keyed by name
     */
    public function __construct(
        public readonly string $name,
        public readonly array $cases,
    ) {
    }

    /**
     * The value every no-argument method returns for every case, keyed by case
     * name then method name.
     *
     * Resolving means calling the methods, so it is left until a consumer asks
     * rather than done while collecting: an application that has no use for the
     * values never has its code run. Only resolvable for real enum classes.
     *
     * @return array<string, array<string, mixed>>
     */
    public function meta(): array
    {
        if (!is_a($this->name, UnitEnum::class, true)) {
            return [];
        }

        return $this->meta ??= EnumMeta::resolve($this->name, array_keys($this->cases));
    }
}
