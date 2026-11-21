<?php
declare(strict_types=1);

namespace Crustum\Scrutator\Trait;

/**
 * File path carried by scanned components.
 */
trait HasFilePathTrait
{
    /**
     * Scanned file path.
     *
     * @var string
     */
    protected string $filePath;

    /**
     * Set the file path.
     *
     * @param string $filePath File path
     * @return static
     */
    public function setFilePath(string $filePath): static
    {
        $this->filePath = $filePath;

        return $this;
    }

    /**
     * Read the file path.
     *
     * @return string
     */
    public function filePath(): string
    {
        return $this->filePath;
    }
}
