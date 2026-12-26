<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Forgetting;

use Yiggle\Hive\Crm\Application\Merging\MergedContacts;
use Yiggle\Hive\Crm\Application\People\PeopleInterface;
use Yiggle\Hive\Crm\Domain\Model\MailConsent;
use Yiggle\Hive\Crm\Domain\Repository\ContactLinkRepositoryInterface;
use Yiggle\Hive\Crm\Domain\Repository\ContactTracesInterface;
use Yiggle\Hive\Crm\Domain\Repository\MailConsentRepositoryInterface;
use Yiggle\Hive\Submission\Application\Privacy\PersonalDataInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * Everything that is kept about one person, whichever of their contacts it is with: to show them, or to erase.
 *
 * @internal
 */
final readonly class PersonalDataOfContact implements PersonalDataExportInterface
{
    public function __construct(
        private MergedContacts $merged,
        private PeopleInterface $people,
        private ContactLinkRepositoryInterface $links,
        private MailConsentRepositoryInterface $consents,
        private ContactTracesInterface $traces,
        private PersonalDataInterface $personalData,
    ) {
    }

    /**
     * @return list<SubmissionInterface>
     */
    public function submissionsOf(string $contactId): array
    {
        return $this->links->submissionsOf($this->contactsOf($contactId), false, [], 1, \PHP_INT_MAX);
    }

    /**
     * @return array{contacts: list<array<string, string|null>>, mailings: list<array<string, string|null>>, submissions: list<array<string, mixed>>}
     */
    #[\Override]
    public function export(string $contactId): array
    {
        $contacts = $this->contactsOf($contactId);

        return [
            'contacts' => array_map(function (string $id): array {
                $person = $this->people->find($id);

                return [
                    'name' => $person?->name,
                    'email' => $person?->email,
                ];
            }, $contacts),
            'mailings' => array_map(static fn (MailConsent $consent): array => [
                'words' => $consent->getWords(),
                'givenAt' => $consent->getGivenAt()->format(\DATE_ATOM),
                'withdrawnAt' => $consent->getWithdrawnAt()?->format(\DATE_ATOM),
            ], $this->consents->ofContacts($contacts)),
            'submissions' => $this->personalData->export($this->submissionsOf($contactId)),
        ];
    }

    public function erase(string $contactId): Erased
    {
        $contacts = $this->contactsOf($contactId);
        $keptSubmissions = $this->personalData->erase($this->submissionsOf($contactId));
        $this->traces->erase($contacts);
        $removed = array_map($this->people->remove(...), $contacts);

        return new Erased($keptSubmissions, \in_array(false, $removed, true));
    }

    /**
     * @return non-empty-list<string>
     */
    private function contactsOf(string $contactId): array
    {
        return $this->merged->allOf($this->merged->headOf($contactId));
    }
}
