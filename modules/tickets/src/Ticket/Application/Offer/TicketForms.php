<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Offer;

use Yiggle\Hive\Form\Application\Template\FormTemplateInterface;
use Yiggle\Hive\Form\Application\Template\FormTemplateSourceInterface;
use Yiggle\Hive\Ticket\Domain\Repository\OccasionRepositoryInterface;

/**
 * A form that sells the tickets of one event: `tickets:<event>:counts` or `tickets:<event>:people`.
 *
 * @internal
 */
final readonly class TicketForms implements FormTemplateSourceInterface
{
    public function __construct(
        private OccasionRepositoryInterface $occasions,
    ) {
    }

    #[\Override]
    public function template(string $key): ?FormTemplateInterface
    {
        if (preg_match('/^tickets:([0-9a-f-]{36}):(counts|people)$/D', $key, $asked) !== 1) {
            return null;
        }
        $occasion = $this->occasions->find($asked[1]);

        return $occasion === null ? null : new TicketFormTemplate($occasion, $asked[2] === 'people');
    }
}
