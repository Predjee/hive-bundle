<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Fulfilment;

use Yiggle\Hive\Notification\Application\Webhook\Payload\WebhookPayloadContributorInterface;
use Yiggle\Hive\Ordering\Domain\Model\DeliveryAddress;
use Yiggle\Hive\Ordering\Domain\Repository\OrderRepositoryInterface;
use Yiggle\Hive\Shop\Domain\Model\Parcel;
use Yiggle\Hive\Shop\Domain\Repository\FulfilmentRepositoryInterface;
use Yiggle\Hive\Shop\Domain\Repository\ParcelRepositoryInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * Where the goods go and how, for a system that sends them. Null on an order without goods.
 *
 * @internal
 */
final readonly class DeliveryWebhookSection implements WebhookPayloadContributorInterface
{
    public function __construct(
        private FulfilmentRepositoryInterface $fulfilments,
        private OrderRepositoryInterface $orders,
        private ParcelRepositoryInterface $parcels,
    ) {
    }

    #[\Override]
    public function submissionFields(SubmissionInterface $submission): array
    {
        return [];
    }

    #[\Override]
    public function sections(SubmissionInterface $submission): array
    {
        $fulfilment = $this->fulfilments->ofSubmission($submission->getUuid());
        $order = $fulfilment === null ? null : $this->orders->findBySubmission($submission);
        if ($fulfilment === null || $order === null) {
            return [
                'delivery' => null,
            ];
        }
        $billing = $order->getBilling();
        $address = $order->getDeliveryAddress() ?? new DeliveryAddress($billing->name, $billing->street, $billing->postalCode, $billing->city, $order->getCustomer()->country);

        return [
            'delivery' => [
                'way' => $fulfilment->getWay()->value,
                'method' => $fulfilment->getMethod(),
                'state' => $fulfilment->getState()->value,
                'trackingUrl' => $fulfilment->getTrackingUrl(),
                'parcels' => $this->parcels($submission->getUuid()),
                'name' => $address->name ?? $billing->name,
                'street' => $address->street,
                'postalCode' => $address->postalCode,
                'city' => $address->city,
                'country' => $address->country,
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function parcels(string $submissionUuid): array
    {
        return array_map(static fn (Parcel $parcel): array => [
            'sentAt' => $parcel->getSentAt()->format(\DATE_ATOM),
            'trackingUrl' => $parcel->getTrackingUrl(),
            'contents' => $parcel->lines(),
        ], $this->parcels->ofSubmission($submissionUuid));
    }
}
