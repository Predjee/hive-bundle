<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Domain\Model;

use Doctrine\ORM\Mapping as ORM;

/**
 * What a line says, and the receipt group and item it is shown under.
 *
 * @internal
 */
#[ORM\Embeddable]
final readonly class OrderLineText
{
    public function __construct(
        #[ORM\Column(name: 'label', type: 'text')]
        public string $label,
        #[ORM\Column(name: 'description', type: 'text', nullable: true)]
        public ?string $description = null,
        #[ORM\Column(name: 'group_key', type: 'string', length: 255, nullable: true)]
        public ?string $groupKey = null,
        #[ORM\Column(name: 'group_title', type: 'text', nullable: true)]
        public ?string $groupTitle = null,
        #[ORM\Column(name: 'item_title', type: 'string', length: 255, nullable: true)]
        public ?string $itemTitle = null,
        #[ORM\Column(name: 'article_number', type: 'string', length: 255, nullable: true)]
        public ?string $articleNumber = null,
    ) {
    }
}
