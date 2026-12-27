<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Bulk\Message;

use Yiggle\Hive\Catalog\Application\Admin\ProductListFilter;

/**
 * Changes the chosen products, or with none chosen every product the list's search and filters find. The handler
 * returns the queued job.
 *
 * @internal
 */
final readonly class StartBulkEditMessage
{
    public const string OPERATION = 'operation';

    /**
     * @param array<string, mixed> $form       the *Change products* form as sent
     * @param list<string>         $productIds
     */
    public function __construct(
        public array $form,
        public string $locale,
        public array $productIds,
        public ProductListFilter $filter,
        public ?string $search,
    ) {
    }
}
