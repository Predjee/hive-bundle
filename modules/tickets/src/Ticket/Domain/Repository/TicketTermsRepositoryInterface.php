<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Domain\Repository;

use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Ticket\Domain\Model\TicketTerms;

/**
 * @internal
 */
interface TicketTermsRepositoryInterface
{
    public function ofForm(string $formUuid): ?TicketTerms;

    /**
     * @return list<TicketTerms>
     */
    public function all(): array;

    /**
     * Those of the form, made when there are none yet. Stored with the next flush.
     */
    public function start(FormInterface $form): TicketTerms;

    public function remove(TicketTerms $terms): void;
}
