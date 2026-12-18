<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\EInvoice\Channel;

/**
 * The alias is stored with each delivery, so it must not change once deliveries use it. A higher priority is asked
 * first.
 *
 * @api
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final readonly class AsEInvoiceChannel
{
    public const string TAG = 'yiggle_hive.e_invoice_channel';

    public function __construct(
        public string $alias,
        public int $priority = 0,
    ) {
    }
}
