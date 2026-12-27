<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Consent;

/**
 * Who may be mailed, for a tool that sends mailings.
 *
 * @api
 */
interface MailConsentsInterface
{
    /**
     * False for an address nobody is known by.
     */
    public function mayBeMailed(string $email): bool;

    /**
     * The page where they withdraw it, for the foot of a mailing and its `List-Unsubscribe` header; a POST withdraws at once. Null
     * when they may not be mailed.
     */
    public function withdrawUrl(string $email): ?string;

    /**
     * Such as after an unsubscribe in the tool that sends the mailings.
     */
    public function withdraw(string $email): void;
}
