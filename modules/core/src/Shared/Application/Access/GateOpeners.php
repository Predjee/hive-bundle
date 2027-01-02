<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Access;

use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/**
 * The gates of every make that is connected, each as `make:gate`.
 *
 * @internal
 */
final readonly class GateOpeners
{
    /**
     * @param iterable<GateOpenerInterface> $makes
     */
    public function __construct(
        #[AutowireIterator(GateOpenerInterface::class)]
        private iterable $makes,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * @return array<string, string> names by `make:gate`
     */
    public function all(): array
    {
        $gates = [];
        foreach ($this->makes as $make) {
            foreach ($make->gates() as $gate => $name) {
                $gates[$make->key() . ':' . $gate] = $name;
            }
        }

        return $gates;
    }

    /**
     * False when it stays closed, which whoever stands there has to hear.
     */
    public function open(string $gate): bool
    {
        [$key, $id] = [...explode(':', $gate, 2), ''];
        foreach ($this->makes as $make) {
            if ($make->key() === $key) {
                return $this->try($make, $id);
            }
        }
        $this->logger->error('No bundle opens the gate {gate} any more.', [
            'gate' => $gate,
        ]);

        return false;
    }

    private function try(GateOpenerInterface $make, string $gate): bool
    {
        try {
            $make->open($gate);
        } catch (GateStaysClosed $problem) {
            $this->logger->error('The gate {gate} did not open: {problem}', [
                'gate' => $make->key() . ':' . $gate,
                'problem' => $problem->getMessage(),
                'exception' => $problem,
            ]);

            return false;
        }

        return true;
    }
}
