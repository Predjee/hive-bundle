<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Connection;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/**
 * Every connected system by its key.
 *
 * @internal
 */
final readonly class ConnectedOrders
{
    public const int MAX_KEY_LENGTH = 64;

    /**
     * @param iterable<ConnectedOrdersInterface> $systems
     */
    public function __construct(
        #[AutowireIterator(ConnectedOrdersInterface::TAG)]
        private iterable $systems = [],
    ) {
    }

    /**
     * @return list<string>
     */
    public function keys(): array
    {
        return array_keys($this->all());
    }

    public function find(string $key): ?ConnectedOrdersInterface
    {
        return $this->all()[$key] ?? null;
    }

    /**
     * What editors call it; the key once it is not connected any more.
     */
    public function nameOf(string $key): string
    {
        return $this->find($key)?->name() ?? $key;
    }

    /**
     * @return array<string, ConnectedOrdersInterface>
     */
    private function all(): array
    {
        $systems = [];
        foreach ($this->systems as $system) {
            $key = $system->key();
            if ($key === '' || \strlen($key) > self::MAX_KEY_LENGTH || isset($systems[$key])) {
                throw new \LogicException(\sprintf('%s needs a key of its own of 1 to %d characters, got "%s".', $system::class, self::MAX_KEY_LENGTH, $key));
            }
            $systems[$key] = $system;
        }

        return $systems;
    }
}
