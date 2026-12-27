<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Admin\Agreement;

/**
 * Prices are what they are without it from then on.
 *
 * @internal
 */
final readonly class RemovePriceAgreementMessage
{
    public function __construct(
        public string $id,
    ) {
    }
}
