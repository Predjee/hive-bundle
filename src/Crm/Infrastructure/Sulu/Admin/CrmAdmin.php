<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Infrastructure\Sulu\Admin;

use Sulu\Bundle\AdminBundle\Admin\Admin;
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItem;
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItemCollection;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderFactoryInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ViewCollection;
use Sulu\Bundle\ContactBundle\Admin\ContactAdmin;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Yiggle\Hive\Crm\Application\Admin\CrmAdminKeys;
use Yiggle\Hive\Shared\Infrastructure\Sulu\Admin\RecordList;
use Yiggle\Hive\Shared\Infrastructure\Sulu\Admin\RecordListTexts;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;

/**
 * What a contact did, as a tab beside Sulu's own details, and *Contacts > Groups*.
 *
 * @internal
 */
#[AutoconfigureTag('sulu.admin')]
final class CrmAdmin extends Admin
{
    /**
     * After Sulu's *People* (10) and *Organizations* (20).
     */
    private const int POSITION_GROUPS = 30;

    private const int POSITION_FOLLOW_UP = 40;

    private const int POSITION_IMPORT = 50;

    /**
     * Between Sulu's *Details* (1024) and *Documents* (2048).
     */
    private const int TAB_ORDER = 1536;

    private const string NAVIGATION_CONTACTS = 'sulu_contact.contacts';

    public function __construct(
        private readonly SecurityCheckerInterface $securityChecker,
        private readonly ViewBuilderFactoryInterface $views,
        private readonly ContactGroupViews $groups,
    ) {
    }

    /**
     * After Sulu's contacts, whose view it is a tab of.
     */
    #[\Override]
    public static function getPriority(): int
    {
        return -10;
    }

    #[\Override]
    public function configureNavigationItems(NavigationItemCollection $navigationItemCollection): void
    {
        if (! $navigationItemCollection->has(self::NAVIGATION_CONTACTS) || ! $this->canSeePeople()) {
            return;
        }
        $groups = new NavigationItem('yiggle_hive.crm.group.navigation');
        $groups->setPosition(self::POSITION_GROUPS);
        $groups->setView(CrmAdminKeys::GROUPS_VIEW);
        $navigationItemCollection->get(self::NAVIGATION_CONTACTS)->addChild($groups);
        $followUp = new NavigationItem('yiggle_hive.crm.note.navigation');
        $followUp->setPosition(self::POSITION_FOLLOW_UP);
        $followUp->setView(CrmAdminKeys::FOLLOW_UPS_VIEW);
        $navigationItemCollection->get(self::NAVIGATION_CONTACTS)->addChild($followUp);
        if ($this->canAddPeople()) {
            $import = new NavigationItem('yiggle_hive.crm.import.navigation');
            $import->setPosition(self::POSITION_IMPORT);
            $import->setView(CrmAdminKeys::IMPORT_VIEW);
            $navigationItemCollection->get(self::NAVIGATION_CONTACTS)->addChild($import);
        }
    }

    #[\Override]
    public function configureViews(ViewCollection $viewCollection): void
    {
        if ($this->canSeePeople()) {
            $this->groups->add($viewCollection, $this->securityChecker->hasPermission(ContactAdmin::CONTACT_SECURITY_CONTEXT, PermissionTypes::EDIT));
            $viewCollection->add(RecordList::opening($this->views, CrmAdminKeys::FOLLOW_UPS_VIEW, '/contact-follow-ups', CrmAdminKeys::RESOURCE_KEY_FOLLOW_UPS, new RecordListTexts('yiggle_hive.crm.note.navigation', 'yiggle_hive.crm.note.nothing_to_do', 'yiggle_hive.crm.note.nothing_to_do_next'), $this->can(PermissionTypes::VIEW) ? CrmAdminKeys::ACTIVITY_VIEW : ContactAdmin::CONTACT_EDIT_FORM_VIEW));
        }
        if ($this->canAddPeople()) {
            $viewCollection->add($this->views->createViewBuilder(CrmAdminKeys::IMPORT_VIEW, '/contact-import', CrmAdminKeys::IMPORT_VIEW));
        }
        if (! $viewCollection->has(ContactAdmin::CONTACT_EDIT_FORM_VIEW) || ! $this->can(PermissionTypes::VIEW)) {
            return;
        }
        $viewCollection->add($this->views->createViewBuilder(CrmAdminKeys::ACTIVITY_VIEW, CrmAdminKeys::ACTIVITY_PATH, CrmAdminKeys::ACTIVITY_VIEW)
            ->setOption('tabTitle', 'yiggle_hive.crm.activity.tab')
            ->setOption('tabOrder', self::TAB_ORDER)
            ->setOption('editable', $this->can(PermissionTypes::EDIT))
            ->setOption('mergeable', $this->securityChecker->hasPermission(ContactAdmin::CONTACT_SECURITY_CONTEXT, PermissionTypes::EDIT))
            ->setOption('downloadable', $this->canSeePeople())
            ->setOption('erasable', $this->can(PermissionTypes::DELETE) && $this->securityChecker->hasPermission(ContactAdmin::CONTACT_SECURITY_CONTEXT, PermissionTypes::DELETE))
            ->setParent(ContactAdmin::CONTACT_EDIT_FORM_VIEW));
    }

    private function canSeePeople(): bool
    {
        return $this->securityChecker->hasPermission(ContactAdmin::CONTACT_SECURITY_CONTEXT, PermissionTypes::VIEW);
    }

    private function canAddPeople(): bool
    {
        return $this->securityChecker->hasPermission(ContactAdmin::CONTACT_SECURITY_CONTEXT, PermissionTypes::ADD);
    }

    private function can(string $permission): bool
    {
        return $this->securityChecker->hasPermission(SubmissionAdminKeys::SECURITY_CONTEXT, $permission);
    }
}
