<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Admin\Agreement;

/**
 * The handler returns the new agreement.
 *
 * @internal
 */
final readonly class CreatePriceAgreementMessage
{
    public function __construct(
        public PriceAgreementInput $input,
    ) {
    }
}
