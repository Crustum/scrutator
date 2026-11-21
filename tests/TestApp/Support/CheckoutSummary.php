<?php
declare(strict_types=1);

namespace TestApp\Support;

use JsonSerializable;

/**
 * Checkout total value object used as an enum metadata return type.
 */
class CheckoutSummary implements JsonSerializable
{
    /**
     * @param int $total Total amount
     * @param string $currency Currency code
     */
    public function __construct(
        public readonly int $total,
        public readonly string $currency,
    ) {
    }

    /**
     * Convert the summary to an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'total' => $this->total,
            'currency' => $this->currency,
        ];
    }

    /**
     * JSON serialization shape.
     *
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return [
            'total' => $this->total,
            'currency' => $this->currency,
        ];
    }
}
