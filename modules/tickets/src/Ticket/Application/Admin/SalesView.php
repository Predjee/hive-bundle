<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Shared\Domain\Money\Currency;
use Yiggle\Hive\Ticket\Domain\Model\Kind;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Repository\TicketSalesInterface;

/**
 * How the sale goes: what was sold each day and of each kind, and who came.
 *
 * @internal
 */
final readonly class SalesView
{
    public function __construct(
        private TicketSalesInterface $sales,
        private SiteClock $clock,
        #[Autowire(param: 'yiggle_hive.currency')]
        private string $currency,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function of(Occasion $occasion): array
    {
        $byKind = $this->sales->byKind($occasion);
        $days = $this->days($occasion);

        return [
            'title' => $occasion->getTitle(),
            'currency' => Currency::of($this->currency)->code,
            'tickets' => array_sum(array_column($days, 'site')) + array_sum(array_column($days, 'door')),
            'worthMinor' => array_sum(array_column($days, 'worthMinor')),
            'days' => $days,
            'kinds' => array_map(static fn (Kind $kind): array => [
                'id' => $kind->getId(),
                'name' => $kind->getName(),
                'places' => $kind->getPlaces(),
                'tickets' => $byKind[$kind->getId()]['tickets'] ?? 0,
                'came' => $byKind[$kind->getId()]['came'] ?? 0,
            ], $occasion->getKinds()),
        ];
    }

    /**
     * @return list<array{day: string, site: int, door: int, worthMinor: int}> the last first
     */
    private function days(Occasion $occasion): array
    {
        $days = [];
        foreach ($this->sales->byHour($occasion) as $row) {
            $day = $this->clock->local($row['at'])->format('Y-m-d');
            $days[$day] ??= [
                'day' => $day,
                'site' => 0,
                'door' => 0,
                'worthMinor' => 0,
            ];
            $days[$day][$row['atTheDoor'] ? 'door' : 'site'] += $row['tickets'];
            $days[$day]['worthMinor'] += $row['worthMinor'];
        }
        krsort($days);

        return array_values($days);
    }
}
