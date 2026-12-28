<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Admin\Order;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Ordering\Application\Order\OrderAddressesInterface;
use Yiggle\Hive\Ordering\Domain\Model\DeliveryAddress;
use Yiggle\Hive\Ordering\Domain\Repository\OrderRepositoryInterface;
use Yiggle\Hive\Shop\Application\Fulfilment\OrderAddress;
use Yiggle\Hive\Shop\Domain\FulfilmentNotPossible;
use Yiggle\Hive\Shop\Domain\Repository\FulfilmentRepositoryInterface;
use Yiggle\Hive\Submission\Domain\Repository\SubmissionRepositoryInterface;

/**
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class ChangeAddressMessageHandler
{
    public function __construct(
        private SubmissionRepositoryInterface $submissions,
        private OrderRepositoryInterface $orders,
        private FulfilmentRepositoryInterface $fulfilments,
        private OrderAddressesInterface $addresses,
    ) {
    }

    /**
     * @throws FulfilmentNotPossible
     */
    public function __invoke(ChangeAddressMessage $message): void
    {
        $submission = $this->submissions->findByUuid($message->submissionUuid);
        $order = $submission === null ? null : $this->orders->findBySubmission($submission);
        $fulfilment = $this->fulfilments->ofSubmission($message->submissionUuid);
        if ($submission === null || $order === null || $fulfilment === null || ! OrderAddress::canChange($order, $fulfilment)) {
            throw FulfilmentNotPossible::alreadyMoved();
        }
        $address = new DeliveryAddress(
            self::text($message->name, DeliveryAddress::MAX_NAME_LENGTH),
            self::text($message->street, DeliveryAddress::MAX_STREET_LENGTH),
            self::text($message->postalCode, DeliveryAddress::MAX_POSTAL_CODE_LENGTH),
            self::text($message->city, DeliveryAddress::MAX_CITY_LENGTH),
            OrderAddress::of($order)->country,
        );
        $this->addresses->correct($order, $address);
    }

    private static function text(string $entered, int $limit): string
    {
        $text = trim($entered);

        return $text === '' || mb_strlen($text) > $limit ? throw FulfilmentNotPossible::incompleteAddress() : $text;
    }
}
