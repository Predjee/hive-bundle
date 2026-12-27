<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\Message;

/**
 * Activates, deactivates or removes several variants of one product. The handler returns the product.
 *
 * @internal
 */
final readonly class ChangeVariantsMessage
{
    public const string ACTIVATE = 'activate';

    public const string DEACTIVATE = 'deactivate';

    public const string REMOVE = 'remove';

    /**
     * @param list<string> $variantIds
     */
    public function __construct(
        public string $productId,
        public array $variantIds,
        public string $action,
    ) {
    }
}
