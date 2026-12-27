<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Consent;

use Yiggle\Hive\Crm\Domain\Model\MailConsent;

/**
 * @internal
 */
interface WithdrawLinkInterface
{
    /**
     * Null when it is not known on which site it was given.
     */
    public function of(MailConsent $consent): ?string;
}
