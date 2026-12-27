<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Model;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * The other system a product comes from, and which of its fields that system fills in. Those are read-only here, as the
 * next run would replace them; every other field is the editors' own.
 *
 * @internal
 */
#[ORM\Embeddable]
final readonly class ProductOrigin
{
    public const int MAX_SOURCE = 64;

    public const string SKU = 'sku';

    public const string ENABLED = 'enabled';

    public const string CATEGORIES = 'categories';

    public const string VARIANTS = 'variants';

    private const string PROPERTY = 'property.';

    /**
     * @param list<string>|null $fields
     */
    private function __construct(
        #[ORM\Column(name: 'source', length: self::MAX_SOURCE, nullable: true)]
        public ?string $source,
        #[ORM\Column(name: 'source_fields', type: Types::JSON, nullable: true)]
        private ?array $fields,
        #[ORM\Column(name: 'source_gone', type: Types::BOOLEAN, options: [
            'default' => false,
        ])]
        public bool $gone,
    ) {
    }

    /**
     * Made and kept here.
     */
    public static function here(): self
    {
        return new self(null, null, false);
    }

    /**
     * @param list<string> $fields     of the constants above
     * @param list<string> $properties codes
     */
    public static function from(string $source, array $fields, array $properties): self
    {
        $owned = [...$fields, ...array_map(static fn (string $code): string => self::PROPERTY . $code, $properties)];
        sort($owned);

        return new self($source, array_values(array_unique($owned)), false);
    }

    /**
     * The source no longer has it. An editor may switch it on again and go on without the source.
     */
    public function asGone(): self
    {
        return new self($this->source, array_values(array_diff($this->fields ?? [], [self::ENABLED])), true);
    }

    public function owns(string $field): bool
    {
        return \in_array($field, $this->fields ?? [], true);
    }

    public function ownsProperty(string $code): bool
    {
        return $this->owns(self::PROPERTY . $code);
    }

    /**
     * @throws CatalogRuleViolation
     */
    public function guard(string $field): void
    {
        if ($this->owns($field)) {
            throw CatalogRuleViolation::because('yiggle_hive.catalog.error.from_source', [
                '{source}' => (string) $this->source,
            ]);
        }
    }

    /**
     * @throws CatalogRuleViolation
     */
    public function guardProperty(string $code): void
    {
        $this->guard(self::PROPERTY . $code);
    }
}
