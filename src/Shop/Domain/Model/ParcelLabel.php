<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain\Model;

use Doctrine\ORM\Mapping as ORM;
use Yiggle\Hive\Shop\Domain\ParcelState;
use Yiggle\Hive\Shop\Domain\ShippingChoice;
use Yiggle\Hive\Shop\Domain\ShippingLabel;

/**
 * The label a shipping service made for a parcel, and what it told about it since.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_shop_parcel_labels')]
#[ORM\UniqueConstraint(name: 'hive_shop_parcel_labels_reference', columns: ['service', 'reference'])]
final class ParcelLabel
{
    #[ORM\Column(name: 'reference', length: 100)]
    private string $reference;

    #[ORM\Column(name: 'tracking_number', length: 100, nullable: true)]
    private ?string $trackingNumber;

    #[ORM\Column(name: 'mime_type', length: 50)]
    private string $mimeType;

    /**
     * Base64, as not every database takes a file in the same way.
     */
    #[ORM\Column(name: 'content', type: 'text')]
    private string $content;

    #[ORM\Column(name: 'state', length: 20, enumType: ParcelState::class)]
    private ParcelState $state = ParcelState::Announced;

    public function __construct(
        #[ORM\Id]
        #[ORM\OneToOne(targetEntity: Parcel::class)]
        #[ORM\JoinColumn(name: 'parcel_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
        private Parcel $parcel,
        #[ORM\Column(name: 'service', length: ShippingChoice::MAX_SERVICE_LENGTH)]
        private string $service,
        ShippingLabel $label,
        #[ORM\Column(name: 'state_at', type: 'datetime_immutable')]
        private \DateTimeImmutable $stateAt,
    ) {
        $this->reference = $label->reference;
        $this->trackingNumber = $label->trackingNumber;
        $this->mimeType = $label->mimeType;
        $this->content = base64_encode($label->content);
    }

    public function getParcel(): Parcel
    {
        return $this->parcel;
    }

    public function getService(): string
    {
        return $this->service;
    }

    public function getReference(): string
    {
        return $this->reference;
    }

    public function getTrackingNumber(): ?string
    {
        return $this->trackingNumber;
    }

    public function getMimeType(): string
    {
        return $this->mimeType;
    }

    public function getContent(): string
    {
        return (string) base64_decode($this->content, true);
    }

    public function getState(): ParcelState
    {
        return $this->state;
    }

    public function getStateAt(): \DateTimeImmutable
    {
        return $this->stateAt;
    }

    /**
     * @return bool whether that is news
     */
    public function moveTo(ParcelState $state, \DateTimeImmutable $at): bool
    {
        if ($state === $this->state || $at < $this->stateAt) {
            return false;
        }
        $this->state = $state;
        $this->stateAt = $at;

        return true;
    }
}
