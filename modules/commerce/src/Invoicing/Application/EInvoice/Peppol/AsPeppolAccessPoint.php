<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\EInvoice\Peppol;

/**
 * @api
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final readonly class AsPeppolAccessPoint
{
    public const string TAG = 'yiggle_hive.peppol_access_point';

    public function __construct(
        public string $alias,
    ) {
    }
}
