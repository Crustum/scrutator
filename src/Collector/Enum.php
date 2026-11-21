<?php
declare(strict_types=1);

namespace Crustum\Scrutator\Collector;

use Cake\Collection\CollectionInterface;
use Crustum\Scrutator\Component\Enum as EnumComponent;
use Crustum\Scrutator\Support\Ignores;
use ReflectionEnum;
use ReflectionEnumBackedCase;

/**
 * Enum collector.
 */
class Enum extends Collector
{
    /**
     * Collect enum components from the scanned paths.
     *
     * Cake collections are lazy generators: a count or a first traversal
     * would close the chain, so the run materializes before returning.
     *
     * @return \Cake\Collection\CollectionInterface<array-key, \Crustum\Scrutator\Component\Enum> Collected enum components
     */
    public function collect(): CollectionInterface
    {
        /** @var list<\Crustum\Scrutator\Component\Enum|null> $mapped */
        $mapped = collection($this->inventory()->enums())
            ->map($this->toComponent(...))
            ->toList();

        /** @var list<\Crustum\Scrutator\Component\Enum> $components */
        $components = array_values(array_filter($mapped));

        return collection($components);
    }

    /**
     * @param class-string<\UnitEnum> $enum Enum class name
     * @return \Crustum\Scrutator\Component\Enum|null
     */
    public function get(string $enum): ?EnumComponent
    {
        return $this->toComponent($enum);
    }

    /**
     * @param class-string<\UnitEnum> $enum Enum class name
     * @return \Crustum\Scrutator\Component\Enum|null
     */
    protected function toComponent(string $enum): ?EnumComponent
    {
        if (!enum_exists($enum)) {
            return null;
        }

        $reflection = new ReflectionEnum($enum);

        if (Ignores::marked($reflection)) {
            return null;
        }

        $cases = [];

        foreach ($reflection->getCases() as $index => $case) {
            if (Ignores::marked($case)) {
                continue;
            }

            $cases[$case->getName()] = $case instanceof ReflectionEnumBackedCase
                ? $case->getBackingValue()
                : $index;
        }

        $component = new EnumComponent($enum, $cases);
        $component->setFilePath((string)$reflection->getFileName());

        return $component;
    }
}
