<?php
declare(strict_types=1);

use Crustum\Scrutator\Collector\EnvironmentVariable;
use Crustum\Scrutator\Component\EnvironmentVariable as EnvironmentVariableComponent;

function environmentDir(): string
{
    $dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . '.env-test-' . uniqid();

    mkdir($dir);

    return $dir;
}

function removeEnvironmentDir(string $dir): void
{
    if (is_file($dir . DIRECTORY_SEPARATOR . '.env')) {
        unlink($dir . DIRECTORY_SEPARATOR . '.env');
    }

    if (is_dir($dir)) {
        rmdir($dir);
    }
}

function environmentValue(string $dir, string $key): mixed
{
    $collector = new EnvironmentVariable();
    $collector->setBasePaths($dir);

    $variable = $collector->collect()
        ->filter(fn(EnvironmentVariableComponent $variable): bool => $variable->key === $key)
        ->first();

    return $variable?->value;
}

beforeEach(function (): void {
    $this->tempDir = environmentDir();
});

afterEach(function (): void {
    removeEnvironmentDir($this->tempDir);
});

describe('environment variable collection', function (): void {
    it('creates EnvironmentVariable components from .env file', function (): void {
        file_put_contents($this->tempDir . DIRECTORY_SEPARATOR . '.env', <<<'ENV'
APP_NAME=MyApp
APP_DEBUG=true
ENV);

        $collector = new EnvironmentVariable();
        $collector->setBasePaths($this->tempDir);

        $variables = $collector->collect();

        expect($variables)->toHaveCount(2);
        expect($variables->first())->toBeInstanceOf(EnvironmentVariableComponent::class);
    });

    it('parses string values correctly', function (): void {
        file_put_contents($this->tempDir . DIRECTORY_SEPARATOR . '.env', <<<'ENV_WRAP'
        APP_NAME=MyApp
        APP_ENV=production
        ENV_WRAP);

        expect(environmentValue($this->tempDir, 'APP_NAME'))->toBe('MyApp');
        expect(environmentValue($this->tempDir, 'APP_ENV'))->toBe('production');
    });

    it('casts integer values', function (): void {
        file_put_contents($this->tempDir . DIRECTORY_SEPARATOR . '.env', <<<'ENV'
CACHE_TTL=3600
MAX_CONNECTIONS=100
ENV);

        $cacheTtl = environmentValue($this->tempDir, 'CACHE_TTL');
        $maxConnections = environmentValue($this->tempDir, 'MAX_CONNECTIONS');

        expect($cacheTtl)->toBe(3600);
        expect($cacheTtl)->toBeInt();
        expect($maxConnections)->toBe(100);
        expect($maxConnections)->toBeInt();
    });

    it('casts float values', function (): void {
        file_put_contents($this->tempDir . DIRECTORY_SEPARATOR . '.env', <<<'ENV'
RATE_LIMIT=1.5
THRESHOLD=0.75
ENV);

        $rateLimit = environmentValue($this->tempDir, 'RATE_LIMIT');
        $threshold = environmentValue($this->tempDir, 'THRESHOLD');

        expect($rateLimit)->toBe(1.5);
        expect($rateLimit)->toBeFloat();
        expect($threshold)->toBe(0.75);
        expect($threshold)->toBeFloat();
    });

    it('handles null values', function (): void {
        file_put_contents($this->tempDir . DIRECTORY_SEPARATOR . '.env', <<<'ENV'
EMPTY_VAR=
ENV);

        expect(environmentValue($this->tempDir, 'EMPTY_VAR'))->toBeNull();
    });

    it('supports variable interpolation', function (): void {
        file_put_contents($this->tempDir . DIRECTORY_SEPARATOR . '.env', <<<'ENV'
BASE_URL=https://example.com
API_URL=${BASE_URL}/api
WEBHOOK_URL=${BASE_URL}/webhook
ENV);

        expect(environmentValue($this->tempDir, 'API_URL'))->toBe('https://example.com/api');
        expect(environmentValue($this->tempDir, 'WEBHOOK_URL'))->toBe('https://example.com/webhook');
    });

    it('supports nested variable interpolation', function (): void {
        file_put_contents($this->tempDir . DIRECTORY_SEPARATOR . '.env', <<<'ENV'
HOST=localhost
PORT=3000
BASE_URL=http://${HOST}:${PORT}
API_URL=${BASE_URL}/api/v1
ENV);

        expect(environmentValue($this->tempDir, 'BASE_URL'))->toBe('http://localhost:3000');
        expect(environmentValue($this->tempDir, 'API_URL'))->toBe('http://localhost:3000/api/v1');
    });

    it('returns empty collection when .env file does not exist', function (): void {
        $collector = new EnvironmentVariable();
        $collector->setBasePaths($this->tempDir);

        $variables = $collector->collect();

        expect($variables)->toBeEmpty();
    });

    it('returns empty collection when no base paths are set', function (): void {
        $collector = new EnvironmentVariable();
        $variables = $collector->collect();

        expect($variables)->toBeEmpty();
    });

    it('handles invalid .env files gracefully', function (): void {
        file_put_contents($this->tempDir . DIRECTORY_SEPARATOR . '.env', <<<'ENV'
VALID_KEY=valid
"INVALID LINE WITHOUT EQUALS
ANOTHER_VALID=value
ENV);

        $collector = new EnvironmentVariable();
        $collector->setBasePaths($this->tempDir);

        $variables = $collector->collect();

        expect($variables)->toBeEmpty();
    });

    it('handles quoted values correctly', function (): void {
        file_put_contents($this->tempDir . DIRECTORY_SEPARATOR . '.env', <<<'ENV'
SINGLE_QUOTED='Hello World'
DOUBLE_QUOTED="Hello World"
WITH_SPACES="  spaced  "
ENV);

        expect(environmentValue($this->tempDir, 'SINGLE_QUOTED'))->toBe('Hello World');
        expect(environmentValue($this->tempDir, 'DOUBLE_QUOTED'))->toBe('Hello World');
        expect(environmentValue($this->tempDir, 'WITH_SPACES'))->toBe('  spaced  ');
    });

    it('follows the Cake dotenv boolean words', function (): void {
        file_put_contents($this->tempDir . DIRECTORY_SEPARATOR . '.env', <<<'ENV'
AFFIRMATIVE=yes
NEGATIVE=no
ENV);

        expect(environmentValue($this->tempDir, 'AFFIRMATIVE'))->toBeTrue();
        expect(environmentValue($this->tempDir, 'NEGATIVE'))->toBeFalse();
    });

    it('uses first base path that contains .env file', function (): void {
        $secondDir = environmentDir();

        file_put_contents($secondDir . DIRECTORY_SEPARATOR . '.env', <<<'ENV'
FROM_SECOND=second
ENV);

        $collector = new EnvironmentVariable();
        $collector->setBasePaths($this->tempDir, $secondDir);

        $variables = $collector->collect();

        $fromSecond = $variables
            ->filter(fn(EnvironmentVariableComponent $variable): bool => $variable->key === 'FROM_SECOND')
            ->first();

        expect($fromSecond)->not->toBeNull();
        expect($fromSecond->value)->toBe('second');

        removeEnvironmentDir($secondDir);
    });
});

describe('explicit dotenv files and JavaScript usages', function (): void {
    it('merges explicit env files after the base .env file', function (): void {
        file_put_contents($this->tempDir . DIRECTORY_SEPARATOR . '.env', <<<'ENV'
FROM_BASE=base
SHARED=base
ENV);

        $extra = $this->tempDir . DIRECTORY_SEPARATOR . 'extra.env';
        file_put_contents($extra, <<<'ENV'
FROM_EXTRA=extra
SHARED=extra
ENV);

        $collector = new EnvironmentVariable();
        $collector->setBasePaths($this->tempDir);
        $collector->setEnvFiles($extra);

        $variables = $collector->collect();

        $byKey = [];
        foreach ($variables as $variable) {
            $byKey[$variable->key] = $variable->value;
        }

        expect($byKey['FROM_BASE'])->toBe('base');
        expect($byKey['FROM_EXTRA'])->toBe('extra');
        expect($byKey['SHARED'])->toBe('base');

        unlink($extra);
    });

    it('skips missing and invalid explicit env files', function (): void {
        $invalid = $this->tempDir . DIRECTORY_SEPARATOR . 'broken.env';
        file_put_contents($invalid, <<<'ENV'
VALID_KEY=valid
"INVALID LINE WITHOUT EQUALS
ENV);

        $collector = new EnvironmentVariable();
        $collector->setBasePaths($this->tempDir);
        $collector->setEnvFiles(
            $this->tempDir . DIRECTORY_SEPARATOR . 'missing.env',
            $invalid,
        );

        expect($collector->collect())->toBeEmpty();

        unlink($invalid);
    });

    it('collects import.meta.env usages from JavaScript roots', function (): void {
        $jsDir = $this->tempDir . DIRECTORY_SEPARATOR . 'js';
        mkdir($jsDir);
        file_put_contents(
            $jsDir . DIRECTORY_SEPARATOR . 'app.ts',
            "const name = import.meta.env.VITE_APP_NAME;\nconst other = import.meta.env.VITE_API_URL;\n",
        );
        file_put_contents(
            $jsDir . DIRECTORY_SEPARATOR . 'notes.txt',
            'import.meta.env.VITE_IGNORED=1',
        );

        $collector = new EnvironmentVariable();
        $collector->setBasePaths($this->tempDir);
        $collector->setJsRoots($jsDir);

        $variables = $collector->collect();

        $byKey = [];
        foreach ($variables as $variable) {
            $byKey[$variable->key] = $variable->value;
        }

        expect($byKey)->toHaveKey('VITE_APP_NAME');
        expect($byKey)->toHaveKey('VITE_API_URL');
        expect($byKey)->not->toHaveKey('VITE_IGNORED');
        expect($byKey['VITE_APP_NAME'])->toBeNull();

        unlink($jsDir . DIRECTORY_SEPARATOR . 'app.ts');
        unlink($jsDir . DIRECTORY_SEPARATOR . 'notes.txt');
        rmdir($jsDir);
    });

    it('prefers dotenv values over JavaScript usages', function (): void {
        $jsDir = $this->tempDir . DIRECTORY_SEPARATOR . 'js';
        mkdir($jsDir);
        file_put_contents(
            $jsDir . DIRECTORY_SEPARATOR . 'app.ts',
            "const name = import.meta.env.VITE_APP_NAME;\n",
        );
        file_put_contents($this->tempDir . DIRECTORY_SEPARATOR . '.env', <<<'ENV'
VITE_APP_NAME=from-dotenv
ENV);

        $collector = new EnvironmentVariable();
        $collector->setBasePaths($this->tempDir);
        $collector->setJsRoots($jsDir);

        $variables = $collector->collect()
            ->filter(fn(EnvironmentVariableComponent $variable): bool => $variable->key === 'VITE_APP_NAME');

        expect($variables)->toHaveCount(1);
        expect($variables->first()->value)->toBe('from-dotenv');

        unlink($jsDir . DIRECTORY_SEPARATOR . 'app.ts');
        rmdir($jsDir);
    });
});
