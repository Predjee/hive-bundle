<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Mail;

/**
 * Where the organisation reads its mail, so a new form reports there from its first submission. The shop answers with the
 * address of the business settings; a project without a shop can alias its own.
 *
 * @api
 */
interface OrganisationMailboxInterface
{
    /**
     * Null when none is known; the editor then fills in who gets the mail.
     */
    public function address(): ?string;
}
