<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\Model\Layout;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * Never changes once saved: an invoice issued with it looks the same in five years, as it keeps the house style and
 * the logo of the moment it was published.
 *
 * @internal
 * @phpstan-import-type DefinitionArray from InvoiceLayoutDefinition
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_invoice_layout_versions')]
#[ORM\UniqueConstraint(name: 'hive_invoice_layout_versions_number', columns: ['layout_id', 'number'])]
final class InvoiceLayoutVersion
{
    #[ORM\Id]
    #[ORM\Column(name: 'id', type: 'string', length: 36)]
    private string $id;

    /**
     * @param DefinitionArray      $definition
     * @param resource|string|null $logo       Doctrine hydrates a blob as a stream
     */
    private function __construct(
        #[ORM\ManyToOne(targetEntity: InvoiceLayout::class)]
        #[ORM\JoinColumn(name: 'layout_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
        private InvoiceLayout $layout,
        #[ORM\Column(name: 'number', type: 'integer')]
        private int $number,
        #[ORM\Column(name: 'definition', type: 'json')]
        private array $definition,
        #[ORM\Column(name: 'logo', type: 'blob', length: 16777215, nullable: true)]
        private mixed $logo,
        #[ORM\Column(name: 'logo_type', type: 'string', length: 20, nullable: true)]
        private ?string $logoType,
        /**
         * @var array<string, mixed>
         */
        #[ORM\Column(name: 'brand', type: 'json')]
        private array $brand,
        #[ORM\Column(name: 'hash', type: 'string', length: 64)]
        private string $hash,
        #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
        private \DateTimeImmutable $createdAt,
        #[ORM\Column(name: 'created_by', type: 'integer', nullable: true)]
        private ?int $createdBy,
    ) {
        $this->id = Uuid::v7()->toRfc4122();
    }

    /**
     * Only for InvoiceLayout::saveVersion(), which numbers the versions. A block no longer registered may stay when the
     * previous version had it; it can never be added.
     *
     * @throws InvalidInvoiceLayout
     */
    public static function create(
        InvoiceLayout $layout,
        int $number,
        InvoiceLayoutDefinition $definition,
        ?InvoiceLogo $logo,
        InvoiceBrand $brand,
        InvoiceBlockCatalogInterface $catalog,
        ?self $previous,
        ?int $createdBy,
        \DateTimeImmutable $now,
    ): self {
        $violations = self::violations($definition, $catalog, $previous?->definition()->blockKeys() ?? []);
        if ($violations !== []) {
            throw new InvalidInvoiceLayout($violations);
        }

        return new self($layout, $number, $definition->toArray(), $logo?->bytes, $logo?->type, $brand->toArray(), self::hashOf($definition, $logo, $brand), $now, $createdBy);
    }

    public static function hashOf(InvoiceLayoutDefinition $definition, ?InvoiceLogo $logo, InvoiceBrand $brand): string
    {
        $json = json_encode([$definition->toArray(), $brand->toArray()], \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES);

        return hash('sha256', $json . "\0" . ($logo->bytes ?? ''));
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getLayout(): InvoiceLayout
    {
        return $this->layout;
    }

    public function getNumber(): int
    {
        return $this->number;
    }

    public function definition(): InvoiceLayoutDefinition
    {
        return InvoiceLayoutDefinition::fromArray($this->definition);
    }

    public function logo(): ?InvoiceLogo
    {
        if (\is_resource($this->logo)) {
            $this->logo = (string) stream_get_contents($this->logo, -1, 0);
        }

        return \is_string($this->logo) && $this->logoType !== null ? InvoiceLogo::fromBytes($this->logo) : null;
    }

    public function brand(): InvoiceBrand
    {
        return InvoiceBrand::fromArray($this->brand);
    }

    /**
     * Added by an invoice when the house style changed: nobody saved it and its layout is the previous one's.
     */
    public function tookOnlyAHouseStyle(?self $previous): bool
    {
        return $previous instanceof self && $this->createdBy === null && $this->definition === $previous->definition;
    }

    public function getHash(): string
    {
        return $this->hash;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getCreatedBy(): ?int
    {
        return $this->createdBy;
    }

    /**
     * @param list<string> $keptBlocks
     *
     * @return list<InvoiceLayoutViolation>
     */
    private static function violations(InvoiceLayoutDefinition $definition, InvoiceBlockCatalogInterface $catalog, array $keptBlocks): array
    {
        $violations = [];
        $placed = [];
        foreach (InvoiceZone::cases() as $zone) {
            foreach ($definition->placementsIn($zone) as $index => $placement) {
                $rule = $catalog->rule($placement->block);
                if ($rule instanceof InvoiceBlockRule) {
                    $placed[$rule->block] = ($placed[$rule->block] ?? 0) + 1;
                }
                $violations = [...$violations, ...self::placementViolations($zone, $index, $placement, $rule, $keptBlocks)];
            }
        }

        return [...$violations, ...self::requiredViolations($catalog, $placed)];
    }

    /**
     * A block no longer known is only allowed where an earlier version already placed it.
     *
     * @param list<string> $keptBlocks
     * @return list<InvoiceLayoutViolation>
     */
    private static function placementViolations(InvoiceZone $zone, int $index, InvoiceBlockPlacement $placement, ?InvoiceBlockRule $rule, array $keptBlocks): array
    {
        $path = \sprintf('zones.%s.%d', $zone->value, $index);
        if ($rule === null) {
            return \in_array($placement->block, $keptBlocks, true) ? [] : [new InvoiceLayoutViolation($path, InvoiceLayoutViolation::UNKNOWN_BLOCK)];
        }

        $violations = $rule->allows($zone) ? [] : [new InvoiceLayoutViolation($path, InvoiceLayoutViolation::ZONE_NOT_ALLOWED)];
        foreach ($rule->rejectedSettings($placement->settings) as $setting) {
            $violations[] = new InvoiceLayoutViolation($path . '.settings.' . $setting, InvoiceLayoutViolation::SETTING);
        }

        return $violations;
    }

    /**
     * Every required block once.
     *
     * @param array<string, int> $placed how often each known block is placed
     * @return list<InvoiceLayoutViolation>
     */
    private static function requiredViolations(InvoiceBlockCatalogInterface $catalog, array $placed): array
    {
        $violations = [];
        foreach ($catalog->required() as $rule) {
            $count = $placed[$rule->block] ?? 0;
            if ($count !== 1) {
                $violations[] = new InvoiceLayoutViolation(
                    'blocks.' . $rule->block,
                    $count === 0 ? InvoiceLayoutViolation::REQUIRED_MISSING : InvoiceLayoutViolation::REQUIRED_TWICE,
                );
            }
        }

        return $violations;
    }
}
