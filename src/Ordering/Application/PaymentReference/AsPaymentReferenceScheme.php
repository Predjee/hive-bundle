<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\PaymentReference;

/**
 * The alias is stored in the shop settings, so it must not change once a shop has chosen the scheme.
 *
 * @api
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final readonly class AsPaymentReferenceScheme
{
    public const string TAG = 'yiggle_hive.payment_reference_scheme';

    public function __construct(
        public string $alias,
    ) {
    }
}
