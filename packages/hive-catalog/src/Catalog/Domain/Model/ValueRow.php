<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Model;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Yiggle\Hive\Catalog\Domain\AttributeType\StorageKind;
use Yiggle\Hive\Catalog\Domain\AttributeType\StoredValue;

/**
 * One stored part of a value, in the one column of its storage kind. Rows are changed in place, so a save never
 * removes and adds the same key in one flush. Changed through its product.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_catalog_values')]
#[ORM\UniqueConstraint(name: 'hive_catalog_value_key', columns: ['owner_id', 'attribute_id', 'locale', 'part', 'position'])]
#[ORM\Index(name: 'hive_catalog_value_string', columns: ['attribute_id', 'string_value'])]
#[ORM\Index(name: 'hive_catalog_value_integer', columns: ['attribute_id', 'integer_value'])]
#[ORM\Index(name: 'hive_catalog_value_date', columns: ['attribute_id', 'date_value'])]
#[ORM\Index(name: 'hive_catalog_value_option', columns: ['attribute_id', 'option_id'])]
#[ORM\Index(name: 'hive_catalog_value_reference', columns: ['reference_kind', 'reference_id'])]
final class ValueRow implements SearchedPartInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::BIGINT)]
    private int|string|null $id = null;

    #[ORM\Column(name: 'string_value', length: 255, nullable: true)]
    private ?string $stringValue = null;

    #[ORM\Column(name: 'text_value', type: Types::TEXT, nullable: true)]
    private ?string $textValue = null;

    #[ORM\Column(name: 'integer_value', type: Types::BIGINT, nullable: true)]
    private int|string|null $integerValue = null;

    #[ORM\Column(name: 'boolean_value', type: Types::BOOLEAN, nullable: true)]
    private ?bool $booleanValue = null;

    #[ORM\Column(name: 'date_value', type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $dateValue = null;

    #[ORM\Column(name: 'datetime_value', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $datetimeValue = null;

    #[ORM\ManyToOne(targetEntity: AttributeOption::class)]
    #[ORM\JoinColumn(name: 'option_id', nullable: true, onDelete: 'RESTRICT')]
    private ?AttributeOption $option = null;

    #[ORM\Column(name: 'reference_kind', length: 30, nullable: true)]
    private ?string $referenceKind = null;

    #[ORM\Column(name: 'reference_id', length: 36, nullable: true)]
    private ?string $referenceId = null;

    /**
     * @var array<array-key, mixed>|null
     */
    #[ORM\Column(name: 'json_value', type: Types::JSON, nullable: true)]
    private ?array $jsonValue = null;

    #[ORM\Column(name: 'owner_id', length: 36)]
    private string $ownerId;

    #[ORM\Column(length: 15)]
    private string $locale;

    public function __construct(
        #[ORM\ManyToOne(targetEntity: Product::class, inversedBy: 'values')]
        #[ORM\JoinColumn(name: 'product_id', nullable: false, onDelete: 'CASCADE')]
        private Product $product,
        #[ORM\ManyToOne(targetEntity: Variant::class)]
        #[ORM\JoinColumn(name: 'variant_id', nullable: true, onDelete: 'CASCADE')]
        private ?Variant $variant,
        ValueKey $key,
        #[ORM\ManyToOne(targetEntity: Attribute::class)]
        #[ORM\JoinColumn(name: 'attribute_id', nullable: false, onDelete: 'RESTRICT')]
        private Attribute $attribute,
        #[ORM\Column(length: 30)]
        private string $part,
        #[ORM\Column(type: Types::SMALLINT)]
        private int $position,
    ) {
        $this->ownerId = $key->ownerId;
        $this->locale = $key->locale;
    }

    /**
     * @param \Closure(string): AttributeOption $option the attribute's option with this id
     */
    public function hold(StoredValue $value, \Closure $option): void
    {
        $this->stringValue = $this->textValue = $this->integerValue = $this->referenceKind = $this->referenceId = null;
        $this->booleanValue = null;
        $this->dateValue = $this->datetimeValue = null;
        $this->option = null;
        $this->jsonValue = null;
        match ($value->kind) {
            StorageKind::String => $this->stringValue = $value->asString(),
            StorageKind::Text => $this->textValue = $value->asString(),
            StorageKind::Integer => $this->integerValue = (string) $value->asInteger(),
            StorageKind::Boolean => $this->booleanValue = $value->asBoolean(),
            StorageKind::Date => $this->dateValue = $value->asDate(),
            StorageKind::DateTime => $this->datetimeValue = $value->asDate(),
            StorageKind::Option => $this->option = $option($value->asString()),
            StorageKind::Reference => [$this->referenceKind, $this->referenceId] = [$value->referenceKind, $value->asString()],
            StorageKind::Structured => $this->jsonValue = $value->asArray(),
        };
    }

    public function stored(StorageKind $kind): ?StoredValue
    {
        return match ($kind) {
            StorageKind::String, StorageKind::Text, StorageKind::Integer, StorageKind::Boolean => $this->scalar($kind),
            default => $this->other($kind),
        };
    }

    /**
     * What it holds, to compare with another row of the same property.
     */
    public function signature(): string
    {
        return json_encode([$this->part, $this->stringValue, $this->textValue, $this->integerValue, $this->booleanValue, $this->dateValue?->format('Y-m-d'), $this->datetimeValue?->format(\DATE_ATOM), $this->option?->getId(), $this->referenceKind, $this->referenceId, $this->jsonValue], \JSON_THROW_ON_ERROR);
    }

    public function key(): ValueKey
    {
        return new ValueKey($this->ownerId, $this->attribute->getId(), $this->locale);
    }

    public function getAttribute(): Attribute
    {
        return $this->attribute;
    }

    public function getVariant(): ?Variant
    {
        return $this->variant;
    }

    public function getPart(): string
    {
        return $this->part;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    #[\Override]
    public function getProduct(): Product
    {
        return $this->product;
    }

    private function scalar(StorageKind $kind): ?StoredValue
    {
        return match ($kind) {
            StorageKind::String => self::when($this->stringValue, StoredValue::string(...)),
            StorageKind::Text => self::when($this->textValue, StoredValue::text(...)),
            StorageKind::Integer => self::when($this->integerValue === null ? null : (int) $this->integerValue, StoredValue::integer(...)),
            default => self::when($this->booleanValue, StoredValue::boolean(...)),
        };
    }

    private function other(StorageKind $kind): ?StoredValue
    {
        return match ($kind) {
            StorageKind::Date => self::when($this->dateValue, StoredValue::date(...)),
            StorageKind::DateTime => self::when($this->datetimeValue, StoredValue::dateTime(...)),
            StorageKind::Option => self::when($this->option?->getId(), StoredValue::option(...)),
            StorageKind::Reference => self::when($this->referenceId, fn (string $id): StoredValue => StoredValue::reference((string) $this->referenceKind, $id)),
            default => self::when($this->jsonValue, StoredValue::structured(...)),
        };
    }

    /**
     * @template T
     *
     * @param T|null                    $raw
     * @param \Closure(T): StoredValue $make
     */
    private static function when(mixed $raw, \Closure $make): ?StoredValue
    {
        return $raw === null ? null : $make($raw);
    }
}
