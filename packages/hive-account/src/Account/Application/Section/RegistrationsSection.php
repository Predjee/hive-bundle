<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\Application\Section;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Account\Application\Customer\Customer;
use Yiggle\Hive\Account\Domain\Repository\ShownFormsInterface;
use Yiggle\Hive\Crm\Application\Linking\ContactSubmissionsInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * What somebody sent without buying, of the forms an editor shows here.
 *
 * @internal
 */
final readonly class RegistrationsSection implements AccountPageInterface
{
    private const int LATEST = 100;

    private const int ON_FIRST_PAGE = 3;

    public function __construct(
        private ContactSubmissionsInterface $sent,
        private ShownFormsInterface $shown,
        private TranslatorInterface $translator,
    ) {
    }

    #[\Override]
    public function key(): string
    {
        return 'account.registrations';
    }

    #[\Override]
    public function position(): int
    {
        return 200;
    }

    #[\Override]
    public function slug(): string
    {
        return 'sent';
    }

    #[\Override]
    public function title(string $locale): string
    {
        return $this->translator->trans('yiggle_hive.account.registrations.title', [], 'yiggle_hive', $locale);
    }

    #[\Override]
    public function template(): string
    {
        return '@YiggleHive/account/_registrations.html.twig';
    }

    #[\Override]
    public function view(Customer $customer, string $locale): ?array
    {
        $sent = $this->rows($customer);

        return $sent === [] ? null : [
            'registrations' => \array_slice($sent, 0, self::ON_FIRST_PAGE),
            'hasMore' => \count($sent) > self::ON_FIRST_PAGE,
        ];
    }

    #[\Override]
    public function page(Customer $customer, string $locale, ?string $item): ?AccountPage
    {
        $sent = $item === null ? $this->rows($customer) : [];

        return $sent === [] ? null : new AccountPage($this->template(), [
            'registrations' => $sent,
            'hasMore' => false,
        ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function rows(Customer $customer): array
    {
        $orders = array_map(static fn (SubmissionInterface $submission): string => $submission->getUuid(), $this->sent->latestOf($customer->contactIds, true, self::LATEST));
        $sent = array_values(array_filter(
            $this->sent->latestOf($customer->contactIds, false, self::LATEST),
            fn (SubmissionInterface $submission): bool => ! \in_array($submission->getUuid(), $orders, true) && $this->shown->contains($submission->getForm()),
        ));

        return array_map(static fn (SubmissionInterface $submission): array => [
            'title' => $submission->getForm()->getTitle(),
            'reference' => $submission->getReference(),
            'sentAt' => $submission->getCreatedAt(),
            'status' => $submission->getStatus()->value,
        ], $sent);
    }
}
