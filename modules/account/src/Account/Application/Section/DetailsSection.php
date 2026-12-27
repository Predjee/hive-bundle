<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\Application\Section;

use Symfony\Component\Intl\Countries;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Account\Application\Customer\Customer;
use Yiggle\Hive\Account\Application\Customer\CustomerDetails;
use Yiggle\Hive\Crm\Application\Consent\MailingsInterface;

/**
 * Who is logged in, whether they get mailings, and what is kept about them.
 *
 * @internal
 */
final readonly class DetailsSection implements AccountPageInterface
{
    public function __construct(
        private MailingsInterface $mailings,
        private TranslatorInterface $translator,
        private CustomerDetails $details,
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
    public function slug(): string
    {
        return 'details';
    }

    #[\Override]
    public function title(string $locale): string
    {
        return $this->translator->trans('yiggle_hive.account.details.title', [], 'yiggle_hive', $locale);
    }

    #[\Override]
    public function template(): string
    {
        return '@YiggleHive/account/_details.html.twig';
    }

    #[\Override]
    public function view(Customer $customer, string $locale): array
    {
        return [
            'mailing' => $this->mailings->of($customer->contactId),
            'details' => $this->details->of($customer),
            'countries' => Countries::getNames($locale),
        ];
    }

    #[\Override]
    public function page(Customer $customer, string $locale, ?string $item): ?AccountPage
    {
        return $item === null ? new AccountPage($this->template(), $this->view($customer, $locale)) : null;
    }
}
