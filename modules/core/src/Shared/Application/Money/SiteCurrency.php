<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Money;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Shared\Domain\Money\Currency;

/**
 * What the site sells in, from `yiggle_hive.currency`: the prices of products, amounts in discount codes and what a new
 * form charges in.
 *
 * @api
 */
final readonly class SiteCurrency
{
    public Currency $currency;

    public function __construct(
        #[Autowire(param: 'yiggle_hive.currency')]
        string $code = 'EUR',
    ) {
        $this->currency = Currency::of($code);
    }
}
