<?php

declare(strict_types=1);

namespace Yiggle\Hive\Slice;

use Symfony\Component\Config\Definition\Builder\NodeBuilder;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\Compiler\PassConfig;

/**
 * A part of the bundle a site has or does not have. It says itself what it is made of and what it needs, so the bundle knows
 * no slice by name and a slice can move to a package of its own.
 *
 * @internal
 */
abstract class Slice
{
    /**
     * Its option under `yiggle_hive`, with `enabled` in it, and its file in `config/definition`.
     */
    abstract public static function key(): string;

    /**
     * Higher than that of every slice it needs. Its tables are made in this order, and it never changes: it is in the name of
     * migrations that ran.
     */
    abstract public static function place(): int;

    /**
     * The directory with its `config`, `migrations` and `templates`: that of its own package, or of the whole bundle.
     */
    public function path(): string
    {
        return \dirname((string) new \ReflectionClass($this)->getFileName(), 3);
    }

    /**
     * Its migrations: Doctrine runs them by name, so the place comes first.
     *
     * @return array<string, string> directory by namespace
     */
    public function migrations(): array
    {
        return [
            \sprintf('Yiggle\Hive\Tables\S%d%s', static::place(), ucfirst(static::key())) => $this->path() . '/migrations/' . static::key(),
        ];
    }

    /**
     * Its bounded contexts, in the order their services are loaded: a later one may replace an alias of an earlier one.
     *
     * @return list<string> names of files in `config/services` and `config/prepend`
     */
    abstract public function contexts(): array;

    /**
     * The slices it cannot do without. What it only works with when it is there, it asks for optionally.
     *
     * @return list<string> keys
     */
    public function needs(): array
    {
        return [];
    }

    /**
     * @param array<string, mixed> $config all of `yiggle_hive`
     */
    public function isOn(array $config): bool
    {
        return \is_array($config[static::key()] ?? null) && ($config[static::key()]['enabled'] ?? false) === true;
    }

    public function options(NodeBuilder $options): void
    {
        $define = require $this->path() . '/config/definition/' . static::key() . '.php';
        \assert($define instanceof \Closure);
        $define($options);
    }

    /**
     * Parameters its options fall back to, also while it is off.
     *
     * @return array<string, scalar>
     */
    public function fallbacks(): array
    {
        return [];
    }

    /**
     * @return iterable<array{0: CompilerPassInterface, 1?: PassConfig::TYPE_*, 2?: int}> with when and in what order each runs
     */
    public function compilerPasses(): iterable
    {
        return [];
    }

    /**
     * What two services may not have the same of.
     *
     * @return array<string, string> tag => the attribute with the key
     */
    public function uniqueKeys(): array
    {
        return [];
    }
}
