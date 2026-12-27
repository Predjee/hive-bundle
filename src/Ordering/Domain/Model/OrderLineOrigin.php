<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Domain\Model;

use Doctrine\ORM\Mapping as ORM;

/**
 * The field, option or host source a line was priced from, and the item it reserves.
 *
 * @internal
 */
#[ORM\Embeddable]
final readonly class OrderLineOrigin
{
    public function __construct(
        #[ORM\Column(name: 'source_field', type: 'string', length: 36, nullable: true)]
        public ?string $sourceField = null,
        #[ORM\Column(name: 'source_key', type: 'string', length: 255, nullable: true)]
        public ?string $sourceKey = null,
        #[ORM\Column(name: 'source_option', type: 'string', length: 255, nullable: true)]
        public ?string $sourceOption = null,
        #[ORM\Column(name: 'item_reference', type: 'string', length: 255, nullable: true)]
        public ?string $itemReference = null,
        #[ORM\Column(name: 'customer_text', type: 'text', nullable: true)]
        public ?string $customerText = null,
        #[ORM\Column(name: 'contents', type: 'text', nullable: true)]
        public ?string $contents = null,
    ) {
    }
}
