<?php

declare(strict_types=1);

namespace Yiggle\Hive\Pricing\UserInterface\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;
use Yiggle\Hive\Pricing\UserInterface\OrderSummary\OrderSummaryNotices;

/**
 * @internal
 */
final class OrderSummaryExtension extends AbstractExtension
{
    public function __construct(
        private readonly OrderSummaryNotices $notices,
    ) {
    }

    #[\Override]
    public function getFunctions(): array
    {
        return [
            new TwigFunction('hive_order_notices', $this->notices->of(...)),
        ];
    }
}
