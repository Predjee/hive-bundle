<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Consent;

/**
 * Whether a contact gets mailings, for the page of who is logged in.
 *
 * @api
 *
 * @use-only
 */
interface MailingsInterface
{
    /**
     * Null when they never agreed or withdrew it.
     */
    public function of(string $contactId): ?Mailing;
}
