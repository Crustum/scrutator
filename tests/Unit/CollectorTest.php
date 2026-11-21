<?php
declare(strict_types=1);

use Cake\Collection\CollectionInterface;
use Crustum\Scrutator\Collector\Collector;

describe('Collector base class', function (): void {
    it('caches the collection after first call', function (): void {
        $collector = new class extends Collector {
            public int $collectCalls = 0;

            public function collect(): CollectionInterface
            {
                $this->collectCalls++;

                return collection(['item1', 'item2']);
            }
        };

        $first = $collector->getCollection();
        $second = $collector->getCollection();

        expect($collector->collectCalls)->toBe(1);
        expect($first)->toBe($second);
    });

    it('runs callbacks on each item', function (): void {
        $collector = new class extends Collector {
            public function collect(): CollectionInterface
            {
                return collection(['a', 'b', 'c']);
            }
        };

        $results = [];

        $callbacks = [
            function ($item) use (&$results): void {
                $results[] = strtoupper($item);
            },
        ];

        $collector->run($callbacks);

        expect($results)->toBe(['A', 'B', 'C']);
    });

    it('runs multiple callbacks on each item', function (): void {
        $collector = new class extends Collector {
            public function collect(): CollectionInterface
            {
                return collection(['x', 'y']);
            }
        };

        $results1 = [];
        $results2 = [];

        $callbacks = [
            function ($item) use (&$results1): void {
                $results1[] = $item . '1';
            },
            function ($item) use (&$results2): void {
                $results2[] = $item . '2';
            },
        ];

        $collector->run($callbacks);

        expect($results1)->toBe(['x1', 'y1']);
        expect($results2)->toBe(['x2', 'y2']);
    });

    it('runs collection callbacks with entire collection', function (): void {
        $collector = new class extends Collector {
            public function collect(): CollectionInterface
            {
                return collection(['a', 'b', 'c']);
            }
        };

        /** @var \Cake\Collection\CollectionInterface|null $receivedCollection */
        $receivedCollection = null;

        $callbacks = [
            function (CollectionInterface $collection) use (&$receivedCollection): void {
                $receivedCollection = $collection;
            },
        ];

        $collector->runOnCollection($callbacks);

        expect($receivedCollection)->toBeInstanceOf(CollectionInterface::class);
        expect($receivedCollection->toArray())->toBe(['a', 'b', 'c']);
    });

    it('runs multiple collection callbacks', function (): void {
        $collector = new class extends Collector {
            public function collect(): CollectionInterface
            {
                return collection([1, 2, 3]);
            }
        };

        $sum = 0;
        $count = 0;

        $callbacks = [
            function (CollectionInterface $collection) use (&$sum): void {
                $sum = $collection->sumOf();
            },
            function (CollectionInterface $collection) use (&$count): void {
                $count = $collection->count();
            },
        ];

        $collector->runOnCollection($callbacks);

        expect($sum)->toBe(6);
        expect($count)->toBe(3);
    });
});
