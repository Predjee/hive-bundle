<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Model;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A product's or variant's completeness in one locale, kept so lists filter and sort on it without counting values.
 * Recorded by the catalogue on every save of its product.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_catalog_completeness')]
#[ORM\Index(name: 'hive_catalog_completeness_locale', columns: ['locale', 'complete'])]
final class Completeness implements SearchedPartInterface
{
    #[ORM\Column(type: Types::SMALLINT)]
    private int $filled = 0;

    #[ORM\Column(type: Types::SMALLINT)]
    private int $required = 0;

    #[ORM\Column(type: Types::BOOLEAN)]
    private bool $complete = false;

    /**
     * @var list<string>
     */
    #[ORM\Column(type: Types::JSON)]
    private array $missing = [];

    public function __construct(
        #[ORM\ManyToOne(targetEntity: Product::class)]
        #[ORM\JoinColumn(name: 'product_id', nullable: false, onDelete: 'CASCADE')]
        private Product $product,
        #[ORM\ManyToOne(targetEntity: Variant::class)]
        #[ORM\JoinColumn(name: 'variant_id', nullable: true, onDelete: 'CASCADE')]
        private ?Variant $variant,
        #[ORM\Id]
        #[ORM\Column(name: 'owner_id', length: 36)]
        private string $ownerId,
        #[ORM\Id]
        #[ORM\Column(length: 15)]
        private string $locale,
    ) {
    }

    public function record(CompletenessScore $score): void
    {
        $this->filled = $score->filled;
        $this->required = $score->required;
        $this->complete = $score->complete;
        $this->missing = $score->missing;
    }

    public function score(): CompletenessScore
    {
        return new CompletenessScore($this->filled, $this->required, $this->complete, $this->missing);
    }

    public function getOwnerId(): string
    {
        return $this->ownerId;
    }

    public function getLocale(): string
    {
        return $this->locale;
    }

    public function getVariant(): ?Variant
    {
        return $this->variant;
    }

    #[\Override]
    public function getProduct(): Product
    {
        return $this->product;
    }
}
