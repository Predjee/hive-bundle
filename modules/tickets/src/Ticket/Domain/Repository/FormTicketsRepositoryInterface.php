<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Domain\Repository;

use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Ticket\Domain\Model\FormTickets;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;

/**
 * @internal
 */
interface FormTicketsRepositoryInterface
{
    public function ofForm(string $formUuid): ?FormTickets;

    /**
     * Those of the form, made when there are none yet. Stored with the next flush.
     */
    public function start(FormInterface $form, Occasion $occasion): FormTickets;

    public function remove(FormTickets $tickets): void;
}
