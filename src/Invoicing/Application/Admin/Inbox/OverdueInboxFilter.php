<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Admin\Inbox;

use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceInterface;
use Yiggle\Hive\Invoicing\Domain\Repository\InvoiceRepositoryInterface;
use Yiggle\Hive\Ordering\Application\Shop\SellerCalendar;
use Yiggle\Hive\Submission\Application\Admin\Inbox\InboxFilterInterface;
use Yiggle\Hive\Submission\Application\Admin\SubmissionListFilter;

/**
 * @internal
 */
#[AsTaggedItem(priority: 44)]
final readonly class OverdueInboxFilter implements InboxFilterInterface
{
    public function __construct(
        private InvoiceRepositoryInterface $invoices,
        private SellerCalendar $calendar,
    ) {
    }

    #[\Override]
    public function key(): string
    {
        return 'overdue';
    }

    #[\Override]
    public function label(): string
    {
        return 'yiggle_hive.submission.inbox.chip.overdue';
    }

    #[\Override]
    public function isOfferedFor(FormInterface $form): bool
    {
        return $this->invoices->existAskingPaymentForForm($form->getUuid());
    }

    #[\Override]
    public function filter(string $formUuid): SubmissionListFilter
    {
        $uuids = array_map(
            static fn (InvoiceInterface $invoice): string => (string) $invoice->getOrder()?->getSubmission()->getUuid(),
            $this->invoices->overdueOfForm($formUuid, $this->calendar->today()),
        );

        return new SubmissionListFilter(uuids: array_values(array_unique($uuids)));
    }
}
