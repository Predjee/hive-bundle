<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Forgetting;

use Yiggle\Hive\Crm\Application\People\PeopleInterface;
use Yiggle\Hive\Crm\Application\People\PersonDetailsInterface;
use Yiggle\Hive\Crm\Domain\Model\ContactNote;
use Yiggle\Hive\Crm\Domain\Model\MailConsent;
use Yiggle\Hive\Crm\Domain\Repository\ContactNoteRepositoryInterface;
use Yiggle\Hive\Crm\Domain\Repository\MailConsentRepositoryInterface;
use Yiggle\Hive\Shop\Application\Customer\KeptForBuyerInterface;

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
        private ContactNoteRepositoryInterface $notes,
        private ?PersonDetailsInterface $details = null,
        private ?KeptForBuyerInterface $shop = null,
    ) {
    }

    /**
     * @param non-empty-list<string> $contactIds of one person
     *
     * @return array{contacts: list<array<string, string|null>>, mailings: list<array<string, string|null>>, notes: list<array<string, string>>, shop?: array<string, list<array<string, string>>>}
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
            'notes' => array_map(static fn (ContactNote $note): array => [
                'writtenAt' => $note->getWrittenAt()->format(\DATE_ATOM),
                'text' => $note->getText(),
            ], $this->notes->ofContacts($contactIds)),
            ...($this->shop === null ? [] : [
                'shop' => $this->shop->export($contactIds, $this->addressesOf($contactIds)),
            ]),
        ];
    }

    /**
     * What other parts keep under their contact or address, while the contacts are still there to say which.
     *
     * @param non-empty-list<string> $contactIds
     */
    public function eraseElsewhere(array $contactIds): void
    {
        $this->shop?->erase($contactIds, $this->addressesOf($contactIds));
    }

    /**
     * @param non-empty-list<string> $contactIds
     *
     * @return list<string>
     */
    private function addressesOf(array $contactIds): array
    {
        return array_values(array_unique(array_filter(array_map(fn (string $id): ?string => $this->people->find($id)?->email, $contactIds))));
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
