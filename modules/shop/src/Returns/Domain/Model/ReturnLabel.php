<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\Domain\Model;

use Doctrine\ORM\Mapping as ORM;
use Yiggle\Hive\Shop\Domain\ShippingChoice;
use Yiggle\Hive\Shop\Domain\ShippingLabel;

/**
 * The label a customer puts on the parcel. Apart from the return, as the file is large.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_return_labels')]
final class ReturnLabel
{
    #[ORM\Column(name: 'reference', length: 100)]
    private string $reference;

    #[ORM\Column(name: 'tracking_url', length: 2000, nullable: true)]
    private ?string $trackingUrl;

    #[ORM\Column(name: 'mime_type', length: 50)]
    private string $mimeType;

    /**
     * Base64, as not every database takes a file in the same way.
     */
    #[ORM\Column(name: 'content', type: 'text')]
    private string $content;

    public function __construct(
        #[ORM\Id]
        #[ORM\OneToOne(targetEntity: CustomerReturn::class)]
        #[ORM\JoinColumn(name: 'return_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
        private CustomerReturn $return,
        #[ORM\Column(name: 'service', length: ShippingChoice::MAX_SERVICE_LENGTH)]
        private string $service,
        ShippingLabel $label,
    ) {
        $this->reference = $label->reference;
        $this->trackingUrl = $label->trackingUrl;
        $this->mimeType = $label->mimeType;
        $this->content = base64_encode($label->content);
    }

    public function getReturn(): CustomerReturn
    {
        return $this->return;
    }

    public function getService(): string
    {
        return $this->service;
    }

    public function getReference(): string
    {
        return $this->reference;
    }

    public function getTrackingUrl(): ?string
    {
        return $this->trackingUrl;
    }

    public function getMimeType(): string
    {
        return $this->mimeType;
    }

    public function getContent(): string
    {
        return (string) base64_decode($this->content, true);
    }
}
