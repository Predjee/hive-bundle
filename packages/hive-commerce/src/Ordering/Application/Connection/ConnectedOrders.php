<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Connection;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/**
 * Every connected system by its name.
 *
 * @internal
 */
final readonly class ConnectedOrders
{
    public const int MAX_NAME_LENGTH = 64;

    /**
     * @param iterable<ConnectedOrdersInterface> $systems
     */
    public function __construct(
        #[AutowireIterator(ConnectedOrdersInterface::class)]
        private iterable $systems = [],
    ) {
    }

    /**
     * @return list<string>
     */
    public function names(): array
    {
        return array_keys($this->all());
    }

    public function find(string $name): ?ConnectedOrdersInterface
    {
        return $this->all()[$name] ?? null;
    }

    /**
     * @return array<string, ConnectedOrdersInterface>
     */
    private function all(): array
    {
        $systems = [];
        foreach ($this->systems as $system) {
            $name = $system->name();
            if ($name === '' || \strlen($name) > self::MAX_NAME_LENGTH || isset($systems[$name])) {
                throw new \LogicException(\sprintf('%s needs a name of its own of 1 to %d characters, got "%s".', $system::class, self::MAX_NAME_LENGTH, $name));
            }
            $systems[$name] = $system;
        }

        return $systems;
    }
}
