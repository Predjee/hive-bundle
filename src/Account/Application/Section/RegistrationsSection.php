<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\Application\Section;

use Yiggle\Hive\Account\Application\Customer\Customer;
use Yiggle\Hive\Account\Domain\Repository\ShownFormsInterface;
use Yiggle\Hive\Crm\Domain\Repository\ContactLinkRepositoryInterface;
use Yiggle\Hive\Submission\Domain\Model\Submission;

/**
 * What somebody sent without buying, of the forms an editor shows here.
 *
 * @internal
 */
final readonly class RegistrationsSection implements AccountSectionInterface
{
    private const int LATEST = 100;

    public function __construct(
        private ContactLinkRepositoryInterface $links,
        private ShownFormsInterface $shown,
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
    public function template(): string
    {
        return '@YiggleHive/account/_registrations.html.twig';
    }

    #[\Override]
    public function view(Customer $customer, string $locale): ?array
    {
        $orders = array_map(static fn (Submission $submission): string => $submission->getUuid(), $this->links->submissionsOf($customer->contactIds, true, [], 1, self::LATEST));
        $sent = array_values(array_filter(
            $this->links->submissionsOf($customer->contactIds, false, [], 1, self::LATEST),
            fn (Submission $submission): bool => ! \in_array($submission->getUuid(), $orders, true) && $this->shown->contains($submission->getForm()),
        ));

        return $sent === [] ? null : [
            'registrations' => array_map(static fn (Submission $submission): array => [
                'title' => $submission->getForm()->getTitle(),
                'reference' => $submission->getReference(),
                'sentAt' => $submission->getCreatedAt(),
                'status' => $submission->getStatus()->value,
            ], $sent),
        ];
    }
}
