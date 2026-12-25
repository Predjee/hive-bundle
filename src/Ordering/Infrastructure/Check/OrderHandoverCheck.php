<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Infrastructure\Check;

use Yiggle\Hive\Ordering\Application\Connection\ConnectedOrders;
use Yiggle\Hive\Ordering\Domain\Repository\OrderHandoverRepositoryInterface;
use Yiggle\Hive\Shared\Application\Check\CheckResult;
use Yiggle\Hive\Shared\Application\Check\DashboardSetupCheckInterface;

/**
 * Whether the connected systems know the orders they should.
 *
 * @internal
 */
final readonly class OrderHandoverCheck implements DashboardSetupCheckInterface
{
    public function __construct(
        private ConnectedOrders $systems,
        private OrderHandoverRepositoryInterface $handovers,
    ) {
    }

    #[\Override]
    public function check(): array
    {
        $systems = $this->systems->keys();
        if ($systems === []) {
            return [];
        }
        $stuck = $this->handovers->countStuck();

        return array_map(fn (string $system): CheckResult => $this->result($this->systems->nameOf($system), $stuck[$system] ?? 0), $systems);
    }

    private function result(string $name, int $stuck): CheckResult
    {
        return $stuck === 0
            ? CheckResult::ok($name, 'Knows every order it should.')
            : CheckResult::warning($name, \sprintf('%d order(s) did not arrive there. They are under To do, with the reason and a button to try again.', $stuck));
    }
}
