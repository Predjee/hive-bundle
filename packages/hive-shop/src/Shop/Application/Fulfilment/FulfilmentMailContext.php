<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Fulfilment;

use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Notification\Application\Mail\Composition\StatusMailOccasion;
use Yiggle\Hive\Notification\Application\Mail\Port\MailContextProviderInterface;
use Yiggle\Hive\Ordering\Domain\Repository\OrderRepositoryInterface;
use Yiggle\Hive\Shop\Domain\FulfilmentMailType;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * The button that follows the parcel, in the mail that says it was sent.
 *
 * @internal
 */
final readonly class FulfilmentMailContext implements MailContextProviderInterface
{
    public function __construct(
        private OrderRepositoryInterface $orders,
        private Parcels $parcels,
    ) {
    }

    /**
     * With one parcel for the whole order there is nothing to say about what is in it.
     */
    #[\Override]
    public function context(FormInterface $form, SubmissionInterface $submission, ?StatusMailOccasion $statusMail): array
    {
        $order = $statusMail?->type === FulfilmentMailType::Sent ? $this->orders->findBySubmission($submission) : null;
        $parcels = $order === null ? [] : $this->parcels->of($order);
        $toCome = $order === null || $parcels === [] ? [] : array_map(static fn (GoodsLeft $left): string => $left->text(), $this->parcels->left($order));
        $last = $parcels[array_key_last($parcels) ?? 0] ?? null;

        return [
            'trackingUrl' => $last?->getTrackingUrl(),
            'inParcel' => \count($parcels) > 1 || $toCome !== [] ? $last?->lines() ?? [] : [],
            'toCome' => $toCome,
        ];
    }
}
