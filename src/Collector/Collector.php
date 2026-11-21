<?php
declare(strict_types=1);

namespace Crustum\Scrutator\Collector;

use Cake\Collection\CollectionInterface;
use Crustum\Scrutator\Support\HasPathsTrait;
use Crustum\Scrutator\Support\Inventory;

/**
 * Collector base: cached collection with callback runners.
 */
abstract class Collector
{
    use HasPathsTrait;

    /**
     * Cached collection.
     *
     * @var \Cake\Collection\CollectionInterface<array-key, mixed>
     */
    protected CollectionInterface $cached;

    /**
     * Run callbacks on each collected item.
     *
     * @param array<callable> $callbacks Callbacks
     * @return void
     */
    public function run(array $callbacks): void
    {
        foreach ($callbacks as $callback) {
            $this->getCollection()->each(fn($item) => $callback($item));
        }
    }

    /**
     * Run callbacks on the whole collection.
     *
     * @param array<callable> $callbacks Callbacks
     * @return void
     */
    public function runOnCollection(array $callbacks): void
    {
        collection($callbacks)->each(fn($callback) => $callback($this->getCollection()));
    }

    /**
     * Read the cached collection.
     *
     * @return \Cake\Collection\CollectionInterface<array-key, mixed>
     */
    public function getCollection(): CollectionInterface
    {
        return $this->cached ??= $this->collect();
    }

    /**
     * Inventory over the app paths.
     *
     * @return \Crustum\Scrutator\Support\Inventory
     */
    protected function inventory(): Inventory
    {
        return Inventory::in(...$this->appPaths);
    }

    /**
     * Collect the items.
     *
     * @return \Cake\Collection\CollectionInterface<array-key, mixed>
     */
    abstract public function collect(): CollectionInterface;
}
