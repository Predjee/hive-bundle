<?php

declare(strict_types=1);

namespace Yiggle\Hive\Picking\Application\Round;

use Yiggle\Hive\Picking\Domain\Model\PickGoods;
use Yiggle\Hive\Shared\Domain\Joined;

/**
 * One product in one box. An order can have it on more lines, as when a promotion gives one for free; whoever picks takes them
 * together.
 *
 * @internal
 */
final readonly class BoxedProduct
{
    private function __construct(
        public int $box,
        public string $label,
        public int $units,
        public int $picked,
        public ?string $text,
    ) {
    }

    /**
     * @param list<PickGoods> $goods
     *
     * @return list<self>
     */
    public static function of(array $goods): array
    {
        $boxed = [];
        foreach ($goods as $one) {
            $key = $one->getOrder()->getBox() . '|' . $one->product();
            $same = $boxed[$key] ?? null;
            $text = Joined::with("\n", [$same?->text, $one->getCustomerText()]);
            $boxed[$key] = new self(
                $one->getOrder()->getBox(),
                $one->getLabel(),
                ($same->units ?? 0) + $one->getUnits(),
                ($same->picked ?? 0) + $one->getPicked(),
                $text === '' ? null : $text,
            );
        }

        return array_values($boxed);
    }
}
