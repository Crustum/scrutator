<?php
declare(strict_types=1);

use Crustum\Scrutator\Trait\HasFilePathTrait;

describe('HasFilePathTrait trait', function (): void {
    it('can set and get file path', function (): void {
        $class = new class {
            use HasFilePathTrait;
        };

        $result = $class->setFilePath('/path/to/file.php');

        expect($result)->toBe($class);
        expect($class->filePath())->toBe('/path/to/file.php');
    });

    it('returns self for method chaining', function (): void {
        $class = new class {
            use HasFilePathTrait;
        };

        $result = $class->setFilePath('/path/to/file.php');

        expect($result)->toBeInstanceOf($class::class);
    });
});
