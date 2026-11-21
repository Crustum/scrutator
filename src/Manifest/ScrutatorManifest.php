<?php
declare(strict_types=1);

namespace Crustum\Scrutator\Manifest;

use Crustum\PluginManifest\Manifest\ManifestOps;
use Crustum\Scrutator\ScrutatorPlugin;

/**
 * Standalone manifest provider for Crustum/Scrutator.
 *
 * Plain class without interface or trait dependencies, so the plugin loads
 * and runs without `crustum/plugin-manifest` installed. Discovered by the
 * installer through the provider convention when the plugin class itself
 * provides no manifest. All package references stay inside method bodies,
 * which only execute when the installer (and therefore the package) exists.
 */
final class ScrutatorManifest
{
    /**
     * Plugin install assets via crustum/plugin-manifest.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function manifest(): array
    {
        $pluginPath = dirname(__DIR__, 2);
        $plugin = ManifestOps::pluginName(ScrutatorPlugin::class);

        return array_merge(
            ManifestOps::manifestConfig(
                $plugin,
                $pluginPath . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'scrutator.php',
                CONFIG . 'scrutator.php',
                false,
            ),
            ManifestOps::manifestBootstrapAppend(
                $plugin,
                "if (file_exists(CONFIG . 'scrutator.php')) {\n    Configure::load('scrutator', 'default');\n}",
                '// Scrutator Plugin Configuration',
            ),
            ManifestOps::manifestStarRepo($plugin, 'Crustum/Scrutator'),
        );
    }
}
