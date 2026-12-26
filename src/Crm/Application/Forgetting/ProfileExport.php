<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Forgetting;

use Yiggle\Hive\Crm\Application\People\PeopleInterface;
use Yiggle\Hive\Crm\Application\People\PersonDetailsInterface;
use Yiggle\Hive\Crm\Domain\Model\MailConsent;
use Yiggle\Hive\Crm\Domain\Repository\MailConsentRepositoryInterface;

/**
 * Who somebody is and what they agreed to, for the file with everything that is kept about them.
 *
 * @internal
 */
final readonly class ProfileExport
{
    public function __construct(
        private PeopleInterface $people,
        private MailConsentRepositoryInterface $consents,
        private ?PersonDetailsInterface $details = null,
    ) {
    }

    /**
     * @param non-empty-list<string> $contactIds of one person
     *
     * @return array{contacts: list<array<string, string|null>>, mailings: list<array<string, string|null>>}
     */
    public function of(array $contactIds): array
    {
        return [
            'contacts' => array_map($this->contact(...), $contactIds),
            'mailings' => array_map(static fn (MailConsent $consent): array => [
                'words' => $consent->getWords(),
                'givenAt' => $consent->getGivenAt()->format(\DATE_ATOM),
                'withdrawnAt' => $consent->getWithdrawnAt()?->format(\DATE_ATOM),
            ], $this->consents->ofContacts($contactIds)),
        ];
    }

    /**
     * @return array<string, string|null>
     */
    private function contact(string $id): array
    {
        $person = $this->people->find($id);
        $details = $this->details?->of($id);

        return [
            'name' => $person?->name,
            'email' => $person?->email,
        ] + ($details === null ? [] : array_filter([
            'phone' => $details->phone,
            'street' => $details->street,
            'postalCode' => $details->postalCode,
            'city' => $details->city,
            'country' => $details->country,
        ]));
    }
}
