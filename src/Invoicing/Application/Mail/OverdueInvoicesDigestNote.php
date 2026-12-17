<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Mail;

use Symfony\Component\Translation\TranslatableMessage;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Invoicing\Domain\Repository\InvoiceRepositoryInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\AdminDigestNoteInterface;
use Yiggle\Hive\Ordering\Application\Shop\SellerCalendar;

/**
 * @internal
 */
final readonly class OverdueInvoicesDigestNote implements AdminDigestNoteInterface
{
    public function __construct(
        private InvoiceRepositoryInterface $invoices,
        private SellerCalendar $calendar,
    ) {
    }

    #[\Override]
    public function notesFor(FormInterface $form): array
    {
        $overdue = \count($this->invoices->overdueOfForm($form->getUuid(), $this->calendar->today()));
        if ($overdue === 0) {
            return [];
        }

        return [new TranslatableMessage('yiggle_hive.mail.digest.overdue', [
            '%count%' => $overdue,
        ], 'yiggle_hive')];
    }
}
