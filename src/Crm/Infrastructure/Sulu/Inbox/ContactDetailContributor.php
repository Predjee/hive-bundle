<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Infrastructure\Sulu\Inbox;

use Psr\Log\LoggerInterface;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Crm\Application\Admin\CrmAdminKeys;
use Yiggle\Hive\Crm\Application\Merging\MergedContacts;
use Yiggle\Hive\Crm\Application\People\PeopleInterface;
use Yiggle\Hive\Crm\Application\People\Person;
use Yiggle\Hive\Crm\Domain\Repository\ContactLinkRepositoryInterface;
use Yiggle\Hive\Form\Application\Admin\FormAccessInterface;
use Yiggle\Hive\Submission\Application\Admin\NoticeTone;
use Yiggle\Hive\Submission\Application\Admin\SectionAction;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;
use Yiggle\Hive\Submission\Application\Admin\SubmissionDetailContributorInterface;
use Yiggle\Hive\Submission\Application\Admin\SubmissionDetailSection;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * Whose submission it is, and that they were here before. After what needs an editor.
 *
 * @internal
 */
#[AsTaggedItem(priority: -10)]
final readonly class ContactDetailContributor implements SubmissionDetailContributorInterface
{
    public function __construct(
        private ContactLinkRepositoryInterface $links,
        private PeopleInterface $people,
        private MergedContacts $merged,
        private FormAccessInterface $access,
        private TranslatorInterface $translator,
        private LoggerInterface $logger,
    ) {
    }

    #[\Override]
    public function sections(SubmissionInterface $submission, string $locale): array
    {
        $link = $this->links->ofSubmission($submission->getUuid());
        $person = $link === null ? null : $this->find($this->merged->headOf($link->getContactId()));
        if ($person === null) {
            return $this->mayChoose($submission) ? [SubmissionDetailSection::notice(NoticeTone::Info, $this->translator->trans('yiggle_hive.crm.contact.none', [], 'admin', $locale))->withActions($this->choose($submission, 'choose', $locale))] : [];
        }
        $notice = SubmissionDetailSection::notice(NoticeTone::Info, $this->translator->trans(match ($before = $this->links->countOf($this->merged->allOf($person->id), false, []) - 1) {
            0 => 'yiggle_hive.crm.contact.first',
            1 => 'yiggle_hive.crm.contact.once',
            default => 'yiggle_hive.crm.contact.more',
        }, [
            '{name}' => $person->name,
            '{count}' => $before,
        ], 'admin', $locale));

        $notice = $person->url === null ? $notice : $notice->withLink($person->url, $this->translator->trans('yiggle_hive.crm.contact.open', [], 'admin', $locale));

        return [$this->mayChoose($submission) ? $notice->withActions($this->choose($submission, 'choose_other', $locale)) : $notice];
    }

    /**
     * An editor of the form's submissions; whether they may see contacts is checked by the dialog's own request.
     */
    private function mayChoose(SubmissionInterface $submission): bool
    {
        return $submission->getData() !== [] && $this->access->isGranted($submission->getForm()->getUuid(), SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT);
    }

    private function choose(SubmissionInterface $submission, string $label, string $locale): SectionAction
    {
        return new SectionAction('choose_contact', $this->translator->trans('yiggle_hive.crm.contact.' . $label, [], 'admin', $locale), CrmAdminKeys::CHOOSE_ROUTE, [
            'uuid' => $submission->getUuid(),
        ], dialog: CrmAdminKeys::CHOOSE_DIALOG);
    }

    /**
     * Contacts can be kept in another system, and one that is away must not close the inbox.
     */
    private function find(string $contactId): ?Person
    {
        try {
            return $this->people->find($contactId);
        } catch (\Throwable $exception) {
            $this->logger->warning('Yiggle Hive: the contact of a submission could not be read.', [
                'contact' => $contactId,
                'exception' => $exception,
            ]);

            return null;
        }
    }

    #[\Override]
    public function actionRoutes(): array
    {
        return [CrmAdminKeys::CHOOSE_ROUTE];
    }

    #[\Override]
    public function timeline(SubmissionInterface $submission): array
    {
        return [];
    }
}
