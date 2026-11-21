<?php
declare(strict_types=1);

namespace TestApp\Support;

use Cake\Core\Configure;

/**
 * Feature flag reads backing conditional ignore markers.
 */
class FeatureFlags
{
    /**
     * Whether the callable fake feature is enabled.
     *
     * @return bool
     */
    public static function fakeEnabled(): bool
    {
        return (bool)Configure::read('features.fake_callable');
    }
}
