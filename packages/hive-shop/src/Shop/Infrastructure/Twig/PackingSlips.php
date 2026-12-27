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
    public function page(array $orders): ?string
    {
        $slips = array_values(array_filter(array_map($this->slip(...), $orders), static fn (array $slip): bool => $slip['lines'] !== []));

        return $slips === [] ? null : $this->twig->render('@YiggleHive/shop/packing_slip.html.twig', [
            'locale' => $slips[0]['locale'],
            'slips' => $slips,
        ]);
    }

    /**
     * @return array{locale: string, reference: string, date: string, address: list<string>, lines: list<PackedItem>}
     */
    private function slip(OrderInterface $order): array
    {
        $submission = $order->getSubmission();
        $locale = $this->locale->of($submission->getForm());

        return [
            'locale' => $locale,
            'reference' => $submission->getReference(),
            'date' => $this->clock->dateText($order->getPlacedAt(), $locale),
            'address' => AddressLines::of($order, $locale),
            'lines' => $this->parcels->toPack($order),
        ];
    }
}
