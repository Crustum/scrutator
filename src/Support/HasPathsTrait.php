<?php
declare(strict_types=1);

namespace Crustum\Scrutator\Support;

/**
 * Path configuration shared by collectors.
 */
trait HasPathsTrait
{
    /**
     * Application paths to scan.
     *
     * @var list<string>
     */
    protected array $appPaths = [];

    /**
     * Base paths to scan.
     *
     * @var list<string>
     */
    protected array $basePaths = [];

    /**
     * Set the base path(s) for the collectors.
     *
     * @param string ...$paths Base paths
     * @return static
     */
    public function setBasePaths(string ...$paths): static
    {
        $this->basePaths = array_values($paths);

        return $this;
    }

    /**
     * Set the app path(s) for the collectors.
     *
     * @param string ...$paths App paths
     * @return static
     */
    public function setAppPaths(string ...$paths): static
    {
        $this->appPaths = array_values($paths);

        return $this;
    }
}
