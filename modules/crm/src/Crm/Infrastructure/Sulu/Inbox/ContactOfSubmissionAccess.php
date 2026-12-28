<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Infrastructure\Sulu\Inbox;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Yiggle\Hive\Crm\Application\Admin\CrmAdminKeys;
use Yiggle\Hive\Crm\Application\People\Person;
use Yiggle\Hive\Form\Application\Admin\FormAccessInterface;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * Somebody who sends orders need not be allowed to see the contacts; a button that leads nowhere is left out.
 *
 * @internal
 */
final readonly class ContactOfSubmissionAccess
{
    public function __construct(
        private FormAccessInterface $forms,
        private SecurityCheckerInterface $security,
    ) {
    }

    /**
     * Contacts of another system have a page there, which asks for a login of its own.
     */
    public function mayOpen(Person $person): bool
    {
        return $person->url !== null && (! str_starts_with($person->url, '#') || $this->maySeeContacts());
    }

    public function mayChoose(SubmissionInterface $submission): bool
    {
        return $submission->getData() !== []
            && $this->maySeeContacts()
            && $this->forms->isGranted($submission->getForm()->getUuid(), SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT);
    }

    private function maySeeContacts(): bool
    {
        return $this->security->hasPermission(CrmAdminKeys::CONTACTS_SECURITY_CONTEXT, PermissionTypes::VIEW);
    }
}
