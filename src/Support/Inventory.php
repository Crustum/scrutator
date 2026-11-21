<?php
declare(strict_types=1);

namespace Crustum\Scrutator\Support;

use FilesystemIterator;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Enum_;
use PhpParser\Node\Stmt\Interface_;
use PhpParser\Node\Stmt\Trait_;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\ParserFactory;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Throwable;

/**
 * File index for scanned paths.
 *
 * Replaces the structure-discoverer scan with a parser-based one: every PHP
 * file yields plain class/interface/enum/trait records (fully qualified name,
 * parent, interfaces). Chains resolve across the whole scanned set at query
 * time, never in the cached records. Ancestry that leaves the scanned paths
 * falls back to autoloadable `is_a` checks, one class at a time.
 *
 * Record shape per fully qualified name:
 * `array{kind: string, extends: string|null, implements: list<string>}`.
 */
class Inventory
{
    /**
     * Index format version.
     *
     * @var int
     */
    protected const VERSION = 1;

    /**
     * Content hash algorithm.
     *
     * @var string
     */
    protected const HASH = 'xxh128';

    /**
     * Prefixes the index files. The cache directory is likely to be shared
     * with the investigator's, so clearing ours must not reach its entries.
     *
     * @var string
     */
    protected const PREFIX = 'inventory-';

    /**
     * Structures found in a set of paths, keyed by those paths.
     *
     * @var array<string, array<string, array{kind: string, extends: string|null, implements: list<string>}>>
     */
    protected static array $scans = [];

    /**
     * @param list<string> $paths Paths to scan
     */
    public function __construct(protected array $paths)
    {
    }

    /**
     * Scan the given paths.
     *
     * @param string ...$paths Paths to scan
     * @return static
     */
    public static function in(string ...$paths): static
    {
        return new static(array_values($paths));
    }

    /**
     * Forget what was read this run, so the next question goes back to the
     * files. What is on disk is left alone.
     *
     * @return void
     */
    public static function flush(): void
    {
        static::$scans = [];
    }

    /**
     * Throw away everything that was read, on disk as well as in memory.
     *
     * @return void
     */
    public static function clear(): void
    {
        static::flush();

        $directory = Config::get('cache.directory');

        if ($directory === null || !is_dir($directory)) {
            return;
        }

        foreach (glob($directory . '/' . self::PREFIX . '*.cache') ?: [] as $file) {
            unlink($file);
        }
    }

    /**
     * Discovered structures keyed by fully qualified name.
     *
     * @return array<string, array{kind: string, extends: string|null, implements: list<string>}>
     */
    public function structures(): array
    {
        return static::$scans[implode('|', $this->paths)] ??= $this->read();
    }

    /**
     * Classes extending any of the given parents, however far up the chain.
     *
     * @param string ...$parents Parent class names
     * @return list<string>
     */
    public function classesExtending(string ...$parents): array
    {
        $structures = $this->structures();
        $found = [];

        foreach ($structures as $fqcn => $structure) {
            if ($structure['kind'] !== 'class') {
                continue;
            }

            foreach ($this->extendsChain($structures, $fqcn) as $ancestor) {
                if (in_array($ancestor, $parents, true)) {
                    $found[] = $fqcn;

                    break;
                }
            }
        }

        return [...$found, ...$this->extendingBeyondScannedPaths(array_values($parents), $found)];
    }

    /**
     * Classes whose ancestry leaves the scanned paths before reaching any of
     * the given parents.
     *
     * A chain is only known while it runs through the files that were read, so
     * a model extending a base model from a package stops at that base model.
     * Where it stops, the ancestor it stopped at is asked instead, which loads
     * that one class rather than every class in the application.
     *
     * @param list<string> $parents Parent class names
     * @param list<string> $found Already found class names
     * @return list<string>
     */
    protected function extendingBeyondScannedPaths(array $parents, array $found): array
    {
        $structures = $this->structures();
        $scanned = [];

        foreach ($structures as $fqcn => $structure) {
            $scanned[$fqcn] = true;
        }

        $alreadyFound = array_flip($found);
        $answers = [];
        $extending = [];

        foreach ($structures as $fqcn => $structure) {
            if ($structure['kind'] !== 'class' || isset($alreadyFound[$fqcn])) {
                continue;
            }

            $chain = $this->extendsChain($structures, $fqcn);
            $outermost = $chain === [] ? $structure['extends'] : end($chain);

            if ($outermost === null || isset($scanned[$outermost])) {
                continue;
            }

            if ($answers[$outermost] ??= $this->isA($outermost, $parents)) {
                $extending[] = $fqcn;
            }
        }

        return $extending;
    }

    /**
     * Whether a class outside the scanned paths extends any of the parents.
     *
     * An ancestor that cannot be loaded is not one anything can be said about.
     *
     * @param string $class Class name
     * @param list<string> $parents Parent class names
     * @return bool
     */
    protected function isA(string $class, array $parents): bool
    {
        try {
            foreach ($parents as $parent) {
                if (is_a($class, $parent, true)) {
                    return true;
                }
            }
        } catch (Throwable) {
        }

        return false;
    }

    /**
     * Classes implementing any of the given interfaces, however far up the chain.
     *
     * @param string ...$interfaces Interface names
     * @return list<string>
     */
    public function classesImplementing(string ...$interfaces): array
    {
        $structures = $this->structures();
        $found = [];

        foreach ($structures as $fqcn => $structure) {
            if ($structure['kind'] !== 'class') {
                continue;
            }

            foreach ($this->implementsChain($structures, $fqcn) as $interface) {
                if (in_array($interface, $interfaces, true)) {
                    $found[] = $fqcn;

                    break;
                }
            }
        }

        return $found;
    }

    /**
     * Discovered enums.
     *
     * @return list<string>
     */
    public function enums(): array
    {
        $found = [];

        foreach ($this->structures() as $fqcn => $structure) {
            if ($structure['kind'] === 'enum') {
                $found[] = $fqcn;
            }
        }

        return $found;
    }

    /**
     * Ancestor class names from the direct parent outward.
     *
     * @param array<string, array{kind: string, extends: string|null, implements: list<string>}> $structures Structures
     * @param string $fqcn Class name
     * @return list<string>
     */
    protected function extendsChain(array $structures, string $fqcn): array
    {
        $chain = [];
        $seen = [$fqcn => true];
        $parent = $structures[$fqcn]['extends'] ?? null;

        while ($parent !== null && !isset($seen[$parent])) {
            $chain[] = $parent;
            $seen[$parent] = true;
            $parent = $structures[$parent]['extends'] ?? null;
        }

        return $chain;
    }

    /**
     * Interface names implemented by a class, including inherited ones.
     *
     * @param array<string, array{kind: string, extends: string|null, implements: list<string>}> $structures Structures
     * @param string $fqcn Class name
     * @return list<string>
     */
    protected function implementsChain(array $structures, string $fqcn): array
    {
        $interfaces = [];

        foreach ([$fqcn, ...$this->extendsChain($structures, $fqcn)] as $class) {
            foreach ($structures[$class]['implements'] ?? [] as $interface) {
                $interfaces[] = $interface;
            }
        }

        return array_values(array_unique($interfaces));
    }

    /**
     * Read every structure in the paths, using the index where it is fresh.
     *
     * The index is written before chains are resolved, because a chain is a
     * fact about the whole set rather than about one file, and a cached
     * record carrying one would stop the next run from working it out again.
     *
     * @return array<string, array{kind: string, extends: string|null, implements: list<string>}> Structures keyed by fully qualified name
     */
    protected function read(): array
    {
        [$stamps, $mtimes] = $this->stampFiles();
        [$cached, $writtenAt] = $this->load();

        $records = [];
        $changed = count($cached) !== count($stamps);

        foreach ($stamps as $file => $stamp) {
            $record = $cached[$file] ?? null;

            if ($record !== null && $record['stamp'] === $stamp && !$this->racy($mtimes[$file], $writtenAt, $file, $record)) {
                $records[$file] = $record;

                continue;
            }

            $records[$file] = $this->record($file, $stamp);
            $changed = true;
        }

        if ($changed) {
            $this->save($records);
        }

        $structures = [];

        foreach ($records as $record) {
            foreach ($record['structures'] as $fqcn => $structure) {
                $structures[$fqcn] = $structure;
            }
        }

        return $structures;
    }

    /**
     * Record the structures declared by one file.
     *
     * A file that cannot be parsed holds nothing to act on, and failing the
     * whole run over one of them is worse than skipping it.
     *
     * @param string $file File path
     * @param string $stamp File stamp
     * @return array{stamp: string, hash: string, structures: array<string, array{kind: string, extends: string|null, implements: list<string>}>} File record
     */
    protected function record(string $file, string $stamp): array
    {
        $contents = file_get_contents($file) ?: '';

        try {
            $structures = $this->parse($contents);
        } catch (Throwable) {
            $structures = [];
        }

        return ['stamp' => $stamp, 'hash' => hash(self::HASH, $contents), 'structures' => $structures];
    }

    /**
     * Discover the declared structures in PHP code.
     *
     * @param string $contents File contents
     * @return array<string, array{kind: string, extends: string|null, implements: list<string>}>
     */
    protected function parse(string $contents): array
    {
        $parser = (new ParserFactory())->createForHostVersion();
        $traverser = new NodeTraverser();
        $traverser->addVisitor(new NameResolver());

        $stmts = $traverser->traverse($parser->parse($contents) ?? []);

        $finder = new NodeFinder();
        $structures = [];

        foreach ($finder->findInstanceOf($stmts, Class_::class) as $node) {
            if ($node->name === null) {
                continue;
            }

            $structures[$node->namespacedName->toString()] = [
                'kind' => 'class',
                'extends' => $node->extends?->toString(),
                'implements' => array_values(array_map(
                    fn($interface): string => $interface->toString(),
                    $node->implements,
                )),
            ];
        }

        foreach ($finder->findInstanceOf($stmts, Enum_::class) as $node) {
            if ($node->name === null) {
                continue;
            }

            $structures[$node->namespacedName->toString()] = [
                'kind' => 'enum',
                'extends' => null,
                'implements' => array_values(array_map(
                    fn($interface): string => $interface->toString(),
                    $node->implements,
                )),
            ];
        }

        foreach ($finder->findInstanceOf($stmts, Interface_::class) as $node) {
            if ($node->name === null) {
                continue;
            }

            $structures[$node->namespacedName->toString()] = [
                'kind' => 'interface',
                'extends' => null,
                'implements' => [],
            ];
        }

        foreach ($finder->findInstanceOf($stmts, Trait_::class) as $node) {
            if ($node->name === null) {
                continue;
            }

            $structures[$node->namespacedName->toString()] = [
                'kind' => 'trait',
                'extends' => null,
                'implements' => [],
            ];
        }

        return $structures;
    }

    /**
     * Whether a file could have changed without its stamp changing.
     *
     * A stamp is the modification time and size, and modification time only
     * has a second of resolution, so a file written in the same second the
     * index was, at the same length, still looks untouched. Renaming a parent
     * class to another of the same length does exactly that, and a watcher
     * runs within the same second as the save that woke it. Files that old or
     * older cannot be in that window, so only the recent ones are read.
     *
     * @param array{stamp: string, hash: string, structures: array<string, array{kind: string, extends: string|null, implements: list<string>}>} $record Cached record
     */
    protected function racy(int $mtime, ?int $writtenAt, string $file, array $record): bool
    {
        if ($writtenAt === null || $mtime < $writtenAt) {
            return false;
        }

        return hash(self::HASH, file_get_contents($file) ?: '') !== $record['hash'];
    }

    /**
     * Modification time and size of every PHP file in the paths, which is what
     * decides whether a file has to be read again. Hashing every file instead
     * would be sturdier but means reading all of them on every run, so only
     * the files recent enough to be ambiguous get hashed. See racy().
     *
     * @return array{0: array<string, string>, 1: array<string, int>}
     */
    protected function stampFiles(): array
    {
        $stamps = [];
        $mtimes = [];

        foreach ($this->paths as $path) {
            if (!is_dir($path)) {
                continue;
            }

            $files = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS),
            );

            /** @var \SplFileInfo $file */
            foreach ($files as $file) {
                if ($file->getExtension() !== 'php') {
                    continue;
                }

                $mtimes[$file->getPathname()] = $mtime = $file->getMTime();
                $stamps[$file->getPathname()] = $mtime . ':' . $file->getSize();
            }
        }

        return [$stamps, $mtimes];
    }

    /**
     * @return array{0: array<string, array{stamp: string, hash: string, structures: array<string, array{kind: string, extends: string|null, implements: list<string>}>}>, 1: int|null}
     */
    protected function load(): array
    {
        $file = $this->cacheFile();

        if ($file === null || !is_file($file)) {
            return [[], null];
        }

        try {
            $raw = file_get_contents($file) ?: '';

            set_error_handler(static fn(): bool => true);

            try {
                $index = unserialize($raw);
            } finally {
                restore_error_handler();
            }
        } catch (Throwable) {
            return [[], null];
        }

        if (!is_array($index) || ($index['version'] ?? null) !== self::VERSION) {
            return [[], null];
        }

        $files = $index['files'] ?? [];

        foreach ($files as $file => $record) {
            $files[$file] = [
                'stamp' => $record['stamp'] ?? '',
                'hash' => $record['hash'] ?? '',
                'structures' => $record['structures'] ?? [],
            ];
        }

        return [$files, $index['written_at'] ?? null];
    }

    /**
     * @param array<string, array{stamp: string, hash: string, structures: array<string, array{kind: string, extends: string|null, implements: list<string>}>}> $records Records by file
     */
    protected function save(array $records): void
    {
        $file = $this->cacheFile();

        if ($file === null) {
            return;
        }

        $directory = dirname($file);

        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        file_put_contents($file, serialize([
            'version' => self::VERSION,
            'written_at' => time(),
            'files' => $records,
        ]));
    }

    /**
     * @return string|null
     */
    protected function cacheFile(): ?string
    {
        $directory = Config::get('cache.directory');

        if ($directory === null) {
            return null;
        }

        return $directory . '/' . self::PREFIX . md5(implode('|', $this->paths)) . '.cache';
    }
}
