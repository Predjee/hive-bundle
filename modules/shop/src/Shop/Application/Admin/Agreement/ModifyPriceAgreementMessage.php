<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Admin\Agreement;

/**
 * The handler returns the changed agreement.
 *
 * @internal
 */
final readonly class ModifyPriceAgreementMessage
{
    public function __construct(
        public string $id,
        public PriceAgreementInput $input,
    ) {
    }
}
