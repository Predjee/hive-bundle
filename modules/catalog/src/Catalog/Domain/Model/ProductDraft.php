<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Model;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Changes to a product in one language that visitors do not see yet: only what differs, so what changes meanwhile stays as it is.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_catalog_product_drafts')]
final class ProductDraft
{
    /**
     * @param array<string, mixed> $changes
     */
    public function __construct(
        #[ORM\Id]
        #[ORM\Column(name: 'product_id', length: 36)]
        private string $productId,
        #[ORM\Id]
        #[ORM\Column(name: 'locale', length: 15)]
        private string $locale,
        #[ORM\Column(name: 'changes', type: Types::JSON)]
        private array $changes,
        #[ORM\Column(name: 'saved_at', type: Types::DATETIME_IMMUTABLE)]
        private \DateTimeImmutable $savedAt,
    ) {
    }

    public function getProductId(): string
    {
        return $this->productId;
    }

    public function getLocale(): string
    {
        return $this->locale;
    }

    /**
     * @return array<string, mixed>
     */
    public function getChanges(): array
    {
        return $this->changes;
    }

    public function getSavedAt(): \DateTimeImmutable
    {
        return $this->savedAt;
    }

    /**
     * @param array<string, mixed> $changes
     */
    public function change(array $changes, \DateTimeImmutable $at): void
    {
        $this->changes = $changes;
        $this->savedAt = $at;
    }
}
