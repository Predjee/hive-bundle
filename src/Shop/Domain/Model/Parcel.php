<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain\Model;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;

/**
 * What went to the customer at one moment: the whole order, or a part of it.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_shop_parcels')]
#[ORM\Index(name: 'hive_shop_parcels_submission', columns: ['submission_uuid', 'sent_at'])]
final class Parcel
{
    #[ORM\Id]
    #[ORM\Column(name: 'id', length: 36)]
    private string $id;

    #[ORM\Column(name: 'submission_uuid', length: 36)]
    private string $submissionUuid;

    /**
     * @param list<array{line: int, units: int, label: string}> $contents
     */
    public function __construct(
        #[ORM\ManyToOne(targetEntity: OrderInterface::class)]
        #[ORM\JoinColumn(name: 'order_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
        private OrderInterface $order,
        #[ORM\Column(name: 'contents', type: 'json')]
        private array $contents,
        #[ORM\Column(name: 'sent_at', type: 'datetime_immutable')]
        private \DateTimeImmutable $sentAt,
        #[ORM\Column(name: 'tracking_url', length: Fulfilment::MAX_LINK_LENGTH, nullable: true)]
        private ?string $trackingUrl = null,
    ) {
        $this->id = Uuid::v7()->toRfc4122();
        $this->submissionUuid = $order->getSubmission()->getUuid();
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getOrder(): OrderInterface
    {
        return $this->order;
    }

    public function getSubmissionUuid(): string
    {
        return $this->submissionUuid;
    }

    public function getSentAt(): \DateTimeImmutable
    {
        return $this->sentAt;
    }

    public function getTrackingUrl(): ?string
    {
        return $this->trackingUrl;
    }

    public function unitsOf(int $lineId): int
    {
        return array_sum(array_column(array_filter($this->contents, static fn (array $one): bool => $one['line'] === $lineId), 'units'));
    }

    /**
     * @return list<string> "2 × Mug"
     */
    public function lines(): array
    {
        return array_map(static fn (array $one): string => $one['units'] > 1 ? $one['units'] . ' × ' . $one['label'] : $one['label'], $this->contents);
    }
}
