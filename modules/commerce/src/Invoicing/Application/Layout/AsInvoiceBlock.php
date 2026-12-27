<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Layout;

/**
 * The key is stored in layout versions, so it must not change once a layout uses it. Prefix it with its owner:
 * `hive.lines`, `app.loyalty_points`.
 *
 * @api
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final readonly class AsInvoiceBlock
{
    public const string TAG = 'yiggle_hive.invoice_block';

    public function __construct(
        public string $key,
    ) {
    }
}
