<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Offer;

use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Submission\Application\Flow\SubmittedDataProcessorInterface;
use Yiggle\Hive\Submission\Application\Flow\SubmittedDataRejected;
use Yiggle\Hive\Ticket\Domain\Repository\FormTicketsRepositoryInterface;

/**
 * Refuses a registration in a form that gives everybody a ticket, when that is called off or not for sale. Where people choose one, it is not there to choose.
 *
 * @internal
 */
final readonly class GivenTicketOnSale implements SubmittedDataProcessorInterface
{
    public function __construct(
        private FormTicketsRepositoryInterface $forms,
        private SiteClock $clock,
    ) {
    }

    #[\Override]
    public function process(FormInterface $form, array $submittedData): array
    {
        $kind = $this->forms->ofForm($form->getUuid())?->getKind();
        if ($kind !== null && ! $kind->isForSaleAt($this->clock->now())) {
            throw new SubmittedDataRejected($kind->getOccasion()->isCalledOff() ? 'yiggle_hive.tickets.called_off' : 'yiggle_hive.tickets.not_for_sale', [
                '%event%' => $kind->getOccasion()->getTitle(),
            ]);
        }

        return $submittedData;
    }
}
