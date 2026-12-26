<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\Application\Section;

use Yiggle\Hive\Account\Application\Customer\Customer;
use Yiggle\Hive\Crm\Application\Consent\MailConsents;

/**
 * Who is logged in, whether they get mailings, and what is kept about them.
 *
 * @internal
 */
final readonly class DetailsSection implements AccountSectionInterface
{
    public function __construct(
        private MailConsents $consents,
    ) {
    }

    #[\Override]
    public function key(): string
    {
        return 'account.details';
    }

    #[\Override]
    public function position(): int
    {
        return 900;
    }

    #[\Override]
    public function template(): string
    {
        return '@YiggleHive/account/_details.html.twig';
    }

    #[\Override]
    public function view(Customer $customer, string $locale): array
    {
        $consent = $this->consents->lastOf($customer->contactId);

        return [
            'mailing' => $consent === null || $consent->getWithdrawnAt() !== null ? null : [
                'words' => $consent->getWords(),
                'url' => $this->consents->linkOf($customer->contactId),
            ],
        ];
    }
}
