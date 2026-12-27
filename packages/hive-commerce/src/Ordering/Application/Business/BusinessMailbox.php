<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Business;

use Yiggle\Hive\Form\Application\Mail\OrganisationMailboxInterface;

/**
 * @internal
 */
final readonly class BusinessMailbox implements OrganisationMailboxInterface
{
    public function __construct(
        private BusinessProfileInterface $business,
    ) {
    }

    #[\Override]
    public function address(): ?string
    {
        return $this->business->email();
    }
}
