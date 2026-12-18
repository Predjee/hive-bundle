<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\Model\Layout;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * One per installation for now; the table allows more, so a layout per form can follow without a schema change.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_invoice_layouts')]
final class InvoiceLayout
{
    #[ORM\Id]
    #[ORM\Column(name: 'id', type: 'string', length: 36)]
    private string $id;

    #[ORM\ManyToOne(targetEntity: InvoiceLayoutVersion::class, cascade: ['persist'])]
    #[ORM\JoinColumn(name: 'current_version_id', referencedColumnName: 'id', nullable: true, onDelete: 'RESTRICT')]
    private ?InvoiceLayoutVersion $currentVersion = null;

    public function __construct(
        #[ORM\Column(name: 'name', type: 'string', length: 100)]
        private string $name,
        #[ORM\Column(name: 'updated_at', type: 'datetime_immutable')]
        private \DateTimeImmutable $updatedAt,
    ) {
        $this->id = Uuid::v7()->toRfc4122();
    }

    /**
     * Saving an unchanged layout returns the current version instead of making a new one.
     *
     * @throws InvalidInvoiceLayout
     */
    public function saveVersion(
        InvoiceLayoutDefinition $definition,
        ?InvoiceLogo $logo,
        InvoiceBrand $brand,
        InvoiceBlockCatalogInterface $catalog,
        ?int $createdBy,
        \DateTimeImmutable $now,
    ): InvoiceLayoutVersion {
        $current = $this->currentVersion;
        if ($current instanceof InvoiceLayoutVersion && $current->getHash() === InvoiceLayoutVersion::hashOf($definition, $logo, $brand)) {
            return $current;
        }

        $this->currentVersion = InvoiceLayoutVersion::create(
            $this,
            ($current?->getNumber() ?? 0) + 1,
            $definition,
            $logo,
            $brand,
            $catalog,
            $current,
            $createdBy,
            $now,
        );
        $this->updatedAt = $now;

        return $this->currentVersion;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getCurrentVersion(): ?InvoiceLayoutVersion
    {
        return $this->currentVersion;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }
}
