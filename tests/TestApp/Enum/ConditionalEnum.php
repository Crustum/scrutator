<?php
declare(strict_types=1);

namespace TestApp\Enum;

use TestApp\Attribute\ConditionalIgnore;
use TestApp\Support\FeatureFlags;

/**
 * Conditionally ignored enum scan target.
 */
enum ConditionalEnum: string
{
    case REAL = 'real';

    #[ConditionalIgnore(unless: 'features.fake')]
    case FAKE = 'fake';

    #[ConditionalIgnore(unless: [FeatureFlags::class, 'fakeEnabled'])]
    case CALLABLE_FAKE = 'callable-fake';

    #[ConditionalIgnore(when: 'features.hide_retired')]
    case RETIRED = 'retired';
}
