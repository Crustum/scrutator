<?php
declare(strict_types=1);

namespace TestApp\Enum;

use Generator;
use RuntimeException;
use TestApp\Attribute\ConditionalIgnore;
use TestApp\Attribute\Ignore;
use TestApp\Enum\Trait\HasTopicTrait;
use TestApp\Support\CheckoutSummary;

/**
 * Metadata-rich enum scan target.
 */
enum MetaEnum: string
{
    use HasTopicTrait;

    case FIRST = 'first';
    case SECOND = 'second';

    /**
     * Human label for the case.
     *
     * @return string
     */
    public function label(): string
    {
        return match ($this) {
            self::FIRST => 'The First',
            self::SECOND => 'The Second',
        };
    }

    /**
     * Static color value.
     *
     * @return string
     */
    public function color(): string
    {
        return 'green';
    }

    /**
     * The opposite case.
     *
     * @return self
     */
    public function next(): self
    {
        return $this === self::FIRST ? self::SECOND : self::FIRST;
    }

    /**
     * Checkout summary value object.
     *
     * @return \TestApp\Support\CheckoutSummary
     */
    public function summary(): CheckoutSummary
    {
        return new CheckoutSummary(total: 100, currency: 'usd');
    }

    /**
     * Tag list with a nested structure.
     *
     * @return array
     */
    public function tags(): array
    {
        return ['one', ['nested' => true]];
    }

    /**
     * First-case-only value.
     *
     * @return string
     */
    public function onlyForFirst(): string
    {
        if ($this === self::SECOND) {
            throw new RuntimeException('Not available.');
        }

        return 'first only';
    }

    /**
     * Unrepresentable return shape.
     *
     * @return object
     */
    public function unrepresentable(): object
    {
        return new class {
        };
    }

    /**
     * Ignored internal note.
     *
     * @return string
     */
    #[Ignore]
    public function internalNote(): string
    {
        return 'held back';
    }

    /**
     * Flagged value behind a feature flag.
     *
     * @return string
     */
    #[ConditionalIgnore(unless: 'features.fake')]
    public function flagged(): string
    {
        return 'flagged';
    }

    /**
     * Prefixed case value.
     *
     * @param string $prefix Prefix
     * @return string
     */
    public function withArgument(string $prefix): string
    {
        return $prefix . $this->value;
    }

    /**
     * Generator shape that yields nothing useful.
     *
     * @return \Generator
     */
    public function generated(): Generator
    {
        yield 'nope';
    }

    /**
     * Void return shape.
     *
     * @return void
     */
    public function nothing(): void
    {
    }

    /**
     * Static helper shape.
     *
     * @return string
     */
    public static function statically(): string
    {
        return 'static';
    }
}
