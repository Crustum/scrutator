<?php
declare(strict_types=1);

namespace Crustum\Scrutator\Collector;

use Cake\Collection\CollectionInterface;
use Crustum\Scrutator\Component\EnvironmentVariable as EnvironmentVariableComponent;
use FilesystemIterator;
use josegonzalez\Dotenv\Loader;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Throwable;

/**
 * Environment variable collector.
 *
 * Reads the first `.env` file found across the base paths with the Cake
 * ecosystem dotenv parser, merges explicit dotenv files and
 * `import.meta.env.VITE_*` usages from JavaScript roots, and maps every
 * entry to a component. Files that cannot be parsed are skipped, so a
 * broken file yields no variables rather than a failed run. First source
 * wins per key.
 */
class EnvironmentVariable extends Collector
{
    /**
     * Explicit dotenv files merged into the collection.
     *
     * @var list<string>
     */
    protected array $envFiles = [];

    /**
     * JavaScript roots scanned for `import.meta.env.VITE_*` usages.
     *
     * @var list<string>
     */
    protected array $jsRoots = [];

    /**
     * Set explicit dotenv files merged into the collection.
     *
     * @param string ...$files Dotenv file paths
     * @return static
     */
    public function setEnvFiles(string ...$files): static
    {
        $this->envFiles = array_values($files);

        return $this;
    }

    /**
     * Set JavaScript roots scanned for env usages.
     *
     * @param string ...$roots JavaScript root paths
     * @return static
     */
    public function setJsRoots(string ...$roots): static
    {
        $this->jsRoots = array_values($roots);

        return $this;
    }

    /**
     * Collect environment variable components.
     *
     * Base paths contribute the first `.env` file found, explicit files
     * fill in missing keys in order, and JavaScript usages add any
     * remaining `VITE_*` names with a null value.
     *
     * @return \Cake\Collection\CollectionInterface<array-key, \Crustum\Scrutator\Component\EnvironmentVariable> Collected variable components
     */
    public function collect(): CollectionInterface
    {
        $variables = [];

        foreach ($this->basePaths as $basePath) {
            $parsed = $this->read($basePath . DIRECTORY_SEPARATOR . '.env');

            if ($parsed === null) {
                continue;
            }

            foreach ($parsed as $key => $value) {
                $key = (string)$key;

                if (!array_key_exists($key, $variables)) {
                    $variables[$key] = $value;
                }
            }

            break;
        }

        foreach ($this->envFiles as $envFile) {
            $parsed = $this->read($envFile);

            if ($parsed === null) {
                continue;
            }

            foreach ($parsed as $key => $value) {
                $key = (string)$key;

                if (!array_key_exists($key, $variables)) {
                    $variables[$key] = $value;
                }
            }
        }

        foreach ($this->jsUsages() as $name) {
            if (!array_key_exists($name, $variables)) {
                $variables[$name] = null;
            }
        }

        /** @var \Cake\Collection\CollectionInterface<array-key, \Crustum\Scrutator\Component\EnvironmentVariable> $components */
        $components = collection($variables)
            ->map(fn(mixed $value, string|int $key): EnvironmentVariableComponent => $this->toComponent((string)$key, $value))
            ->values();

        return collection($components->toList());
    }

    /**
     * Parse one dotenv file, returning null when it is missing or invalid.
     *
     * @param string $envPath Dotenv file path
     * @return array<string, mixed>|null Parsed variables, or null to keep looking
     */
    protected function read(string $envPath): ?array
    {
        if (!is_file($envPath)) {
            return null;
        }

        try {
            $parsed = (new Loader([$envPath]))->parse()->toArray();
        } catch (Throwable) {
            return null;
        }

        return is_array($parsed) ? $parsed : null;
    }

    /**
     * Map one parsed entry to a variable component.
     *
     * @param string $key Variable name
     * @param mixed $value Parsed value
     * @return \Crustum\Scrutator\Component\EnvironmentVariable Variable component
     */
    protected function toComponent(string $key, mixed $value): EnvironmentVariableComponent
    {
        return new EnvironmentVariableComponent($key, $this->resolveValue($value));
    }

    /**
     * Find `import.meta.env.VITE_*` usages across the JavaScript roots.
     *
     * @return list<string> Variable names
     */
    protected function jsUsages(): array
    {
        $names = [];

        foreach ($this->jsRoots as $root) {
            if (!is_dir($root)) {
                continue;
            }

            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
            );

            foreach ($iterator as $file) {
                if (!$file->isFile() || !in_array($file->getExtension(), ['ts', 'vue', 'tsx', 'js'], true)) {
                    continue;
                }

                $code = file_get_contents($file->getPathname());

                if (!is_string($code)) {
                    continue;
                }

                if (preg_match_all('/import\.meta\.env\.(VITE_[A-Z0-9_]+)/', $code, $matches)) {
                    foreach ($matches[1] as $name) {
                        $names[$name] = true;
                    }
                }
            }
        }

        return array_keys($names);
    }

    /**
     * Normalize a parsed dotenv value to a representable scalar.
     *
     * Empty values become null and numeric strings become their int or
     * float equivalent; everything else stays as parsed.
     *
     * @param mixed $value Parsed value
     * @return mixed Normalized value
     */
    protected function resolveValue(mixed $value): mixed
    {
        if ($value === '' || $value === null) {
            return null;
        }

        if (is_numeric($value)) {
            return str_contains((string)$value, '.') ? (float)$value : (int)$value;
        }

        return $value;
    }
}
