<?php
declare(strict_types=1);

namespace Crustum\Scrutator\Collector;

use Cake\Collection\CollectionInterface;
use Crustum\Broadcasting\Event\BroadcastableInterface;
use Crustum\Investigator\Analyzed\ClassLikeResult;
use Crustum\Investigator\Analyzed\MethodResult;
use Crustum\Investigator\Analyzed\PropertyResult;
use Crustum\Investigator\Analyzer\Analyzer;
use Crustum\Investigator\Type\ArrayType;
use Crustum\Investigator\Type\Contract\Type as TypeContract;
use Crustum\Investigator\Type\StringType;
use Crustum\Scrutator\Component\BroadcastEvent as BroadcastEventComponent;
use Crustum\Scrutator\Support\Ignores;

/**
 * Broadcast event collector.
 *
 * Discovers application classes implementing the broadcasting contract and
 * maps each one to an event component. The event name comes from the
 * analyzed `broadcastEvent()` string literal, falling back to the class name
 * when the name is built at runtime. The payload comes from the analyzed
 * `broadcastData()` return type, falling back to the public properties when
 * the method is missing or marked to be ignored.
 */
class BroadcastEvent extends Collector
{
    /**
     * Investigator analyzer used to read event names and payload shapes.
     *
     * @var \Crustum\Investigator\Analyzer\Analyzer Analyzer
     */
    protected Analyzer $analyzer;

    /**
     * @param \Crustum\Investigator\Analyzer\Analyzer $analyzer Analyzer reading event classes
     */
    public function __construct(Analyzer $analyzer)
    {
        $this->analyzer = $analyzer;
    }

    /**
     * Collect broadcast event components from the scanned paths.
     *
     * Marked events are left out, so the returned collection only holds
     * events that take part in the generated output.
     *
     * @return \Cake\Collection\CollectionInterface<array-key, \Crustum\Scrutator\Component\BroadcastEvent> Collected event components
     */
    public function collect(): CollectionInterface
    {
        /** @var \Cake\Collection\CollectionInterface<array-key, \Crustum\Scrutator\Component\BroadcastEvent> $events */
        $events = collection($this->inventory()->classesImplementing(BroadcastableInterface::class))
            ->map($this->toBroadcastEvent(...))
            ->filter()
            ->values();

        return collection($events->toList());
    }

    /**
     * Map an event class to its component, leaving marked events out.
     *
     * @param string $class Event class name
     * @return \Crustum\Scrutator\Component\BroadcastEvent|null Event component, or null when the event is unknown or marked
     */
    protected function toBroadcastEvent(string $class): ?BroadcastEventComponent
    {
        if (!class_exists($class)) {
            return null;
        }

        $analyzed = $this->analyzer->analyzeClass($class)->result();

        if (!$analyzed instanceof ClassLikeResult) {
            return null;
        }

        if ($analyzed->isIgnored() || Ignores::markedClass($class)) {
            return null;
        }

        $event = new BroadcastEventComponent(
            $this->resolveEventName($analyzed, $class),
            $class,
            $this->resolveBroadcastData($analyzed),
        );
        $event->setFilePath($analyzed->filePath());

        return $event;
    }

    /**
     * Resolve the broadcast name of an analyzed event.
     *
     * A `broadcastEvent()` method that builds its name at runtime has no
     * literal to read, so the class name stays the best answer available.
     *
     * @param \Crustum\Investigator\Analyzed\ClassLikeResult $analyzed Analyzed event class
     * @param class-string $class Event class name
     * @return string Resolved event name
     */
    protected function resolveEventName(ClassLikeResult $analyzed, string $class): string
    {
        if (!$analyzed->hasMethod('broadcastEvent')) {
            return $class;
        }

        $method = $analyzed->getMethod('broadcastEvent');

        if (!$method instanceof MethodResult) {
            return $class;
        }

        $returnType = $method->returnType();

        if ($returnType instanceof StringType && $returnType->value !== null) {
            return $returnType->value;
        }

        return $class;
    }

    /**
     * Resolve the payload type of an analyzed event.
     *
     * Reads the `broadcastData()` return type when the method exists and is
     * visible; otherwise the payload is the shape of the public properties.
     *
     * @param \Crustum\Investigator\Analyzed\ClassLikeResult $analyzed Analyzed event class
     * @return \Crustum\Investigator\Type\Contract\Type Resolved payload type
     */
    protected function resolveBroadcastData(ClassLikeResult $analyzed): TypeContract
    {
        if ($analyzed->hasMethod('broadcastData')) {
            $method = $analyzed->getMethod('broadcastData');

            if ($method instanceof MethodResult) {
                return $method->returnType();
            }
        }

        /** @var array<string, \Crustum\Investigator\Type\Contract\Type> $data */
        $data = collection($analyzed->publicProperties())
            ->filter(fn(PropertyResult $property): bool => $property->type instanceof TypeContract)
            ->combine(
                fn(PropertyResult $property): string => $property->name,
                fn(PropertyResult $property): mixed => $property->type,
            )
            ->toArray();

        return new ArrayType($data);
    }
}
