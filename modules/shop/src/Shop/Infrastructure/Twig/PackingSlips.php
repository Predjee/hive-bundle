<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Twig;

use Twig\Environment;
use Yiggle\Hive\Form\Application\Locale\FormLocaleInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Shop\Application\Fulfilment\AddressLines;
use Yiggle\Hive\Shop\Application\Fulfilment\PackedItem;
use Yiggle\Hive\Shop\Application\Fulfilment\PackingSlipsInterface;
use Yiggle\Hive\Shop\Application\Fulfilment\Parcels;

/**
 * @internal
 */
final readonly class PackingSlips implements PackingSlipsInterface
{
    public function __construct(
        private Parcels $parcels,
        private FormLocaleInterface $locale,
        private Environment $twig,
        private SiteClock $clock,
    ) {
    }

    #[\Override]
    public function page(array $orders, array $units = []): ?string
    {
        $slips = array_values(array_filter(array_map(fn (OrderInterface $order): array => $this->slip($order, $units[$order->getId()] ?? null), $orders), static fn (array $slip): bool => $slip['lines'] !== []));

        return $slips === [] ? null : $this->twig->render('@YiggleHive/shop/packing_slip.html.twig', [
            'locale' => $slips[0]['locale'],
            'slips' => $slips,
        ]);
    }

    /**
     * @param array<int, int>|null $units
     *
     * @return array{locale: string, reference: string, date: string, address: list<string>, lines: list<PackedItem>, later: list<PackedItem>}
     */
    private function slip(OrderInterface $order, ?array $units): array
    {
        [$lines, $later] = $units === null ? [$this->parcels->toPack($order), []] : $this->parcels->packed($order, $units);
        $submission = $order->getSubmission();
        $locale = $this->locale->of($submission->getForm());

        return [
            'locale' => $locale,
            'reference' => $submission->getReference(),
            'date' => $this->clock->dateText($order->getPlacedAt(), $locale),
            'address' => AddressLines::of($order, $locale),
            'lines' => $lines,
            'later' => $later,
        ];
    }
}
