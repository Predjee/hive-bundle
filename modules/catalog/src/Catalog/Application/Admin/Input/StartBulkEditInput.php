<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\Input;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * The products to change, chosen one by one or by the list's filter and search, and the values to give them; counting
 * them reads the same fields from the query.
 *
 * @internal
 */
final readonly class StartBulkEditInput
{
    /**
     * @param array<string, mixed>  $form   the product form's fields that change
     * @param list<string>          $ids
     * @param array<array-key, mixed> $filter the list's filter, as the list sends it
     */
    public function __construct(
        public array $form = [],
        #[Assert\All([new Assert\Type('string')])]
        public array $ids = [],
        public array $filter = [],
        public ?string $search = null,
    ) {
    }

    public function search(): ?string
    {
        return $this->search === null || trim($this->search) === '' ? null : trim($this->search);
    }
}
