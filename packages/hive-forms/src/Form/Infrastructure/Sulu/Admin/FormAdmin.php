<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Infrastructure\Sulu\Admin;

use Sulu\Bundle\ActivityBundle\Infrastructure\Sulu\Admin\View\ActivityViewBuilderFactoryInterface;
use Sulu\Bundle\AdminBundle\Admin\Admin;
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItem;
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItemCollection;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderFactoryInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ViewCollection;
use Sulu\Bundle\ReferenceBundle\Infrastructure\Sulu\Admin\View\ReferenceViewBuilderFactoryInterface;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Yiggle\Hive\Form\Application\Admin\FormAdminKeys;
use Yiggle\Hive\Form\Application\Admin\FormAdminPermissions;
use Yiggle\Hive\Form\Application\Admin\FormKindScreens;
use Yiggle\Hive\Form\Application\Kind\FormKindRegistry;
use Yiggle\Hive\Form\Infrastructure\Sulu\Admin\View\FormEditTabs;
use Yiggle\Hive\Form\Infrastructure\Sulu\Admin\View\FormInsightsViews;
use Yiggle\Hive\Form\Infrastructure\Sulu\Admin\View\FormKindViews;
use Yiggle\Hive\Form\Infrastructure\Sulu\Admin\View\FormListViews;
use Yiggle\Hive\Form\Infrastructure\Sulu\Admin\View\FormPermissionsCheck;
use Yiggle\Hive\Form\Infrastructure\Sulu\Admin\View\FormPermissionsView;
use Yiggle\Hive\Form\Infrastructure\Sulu\Admin\View\FormsWorkspace;
use Yiggle\Hive\Form\Infrastructure\Sulu\Admin\View\FormViewConfiguratorInterface;
use Yiggle\Hive\Shared\Application\Admin\HiveAdminKeys;

/**
 * Navigation and security contexts; the views come from the configurators, in order. Other contexts run after it (lower
 * priority) and hang their sub items and tabs onto it.
 *
 * @internal
 */
#[AutoconfigureTag('sulu.admin')]
final class FormAdmin extends Admin
{
    /**
     * After Sulu's content and media (30), before its contacts (40).
     */
    private const int POSITION = 35;

    private const array FORM_DETAIL_VIEWS = [
        FormAdminKeys::ADD_VIEW,
        FormAdminKeys::ADD_VIEW . '.details',
        FormAdminKeys::EDIT_VIEW,
        FormAdminKeys::EDIT_VIEW . '.details',
        FormAdminKeys::OVERVIEW_VIEW,
        FormAdminKeys::EDIT_VIEW . '.steps',
        FormAdminKeys::EDIT_VIEW . '.email',
        FormInsightsViews::VIEW,
        FormInsightsViews::VIEW . '.activity',
        FormInsightsViews::VIEW . '.reference',
        FormPermissionsView::VIEW,
    ];

    private readonly FormKindViews $kindViews;

    /**
     * @var list<FormViewConfiguratorInterface>
     */
    private readonly array $configurators;

    public function __construct(
        ViewBuilderFactoryInterface $viewBuilderFactory,
        private readonly SecurityCheckerInterface $securityChecker,
        ?ActivityViewBuilderFactoryInterface $activityViewBuilderFactory = null,
        ?ReferenceViewBuilderFactoryInterface $referenceViewBuilderFactory = null,
        FormKindRegistry $kinds = new FormKindRegistry(),
    ) {
        $permissions = new FormPermissionsCheck($securityChecker);
        $workspace = new FormsWorkspace($viewBuilderFactory, $permissions);
        $this->kindViews = new FormKindViews($viewBuilderFactory, $workspace, $kinds);
        $this->configurators = [
            new FormListViews($viewBuilderFactory, $workspace),
            new FormEditTabs($viewBuilderFactory, $permissions),
            new FormInsightsViews($viewBuilderFactory, $activityViewBuilderFactory, $referenceViewBuilderFactory),
            new FormPermissionsView($viewBuilderFactory, $permissions),
            $this->kindViews,
        ];
    }

    // Sulu runs admins by descending priority: Form 40, Submission 30, Webhook 20, money contexts 10, Processing 5.
    // That fixes the tab order of the form and the order of the permission list.
    #[\Override]
    public static function getPriority(): int
    {
        return 40;
    }

    #[\Override]
    public function configureNavigationItems(NavigationItemCollection $navigationItemCollection): void
    {
        if (! $this->canView()) {
            return;
        }

        $forms = new NavigationItem(FormAdminKeys::NAVIGATION_FORMS);
        $forms->setIcon('su-list-check');
        $forms->setPosition(self::POSITION);
        $forms->setView(FormAdminKeys::LIST_VIEW);
        // Adding and editing a form live outside /hive, so the path prefix does not cover them.
        $forms->setChildViews(self::FORM_DETAIL_VIEWS);
        $navigationItemCollection->add($forms);

        foreach ($this->kindViews->navigations() as $key => $navigation) {
            if (! $navigation->inMenu) {
                continue;
            }
            $item = new NavigationItem($navigation->label);
            $item->setIcon($navigation->icon);
            $item->setPosition($navigation->position);
            $item->setView(FormKindScreens::listView($key));
            $item->setChildViews([FormKindScreens::addView($key), FormKindScreens::addView($key) . '.details']);
            $navigationItemCollection->add($item);
        }
    }

    #[\Override]
    public function configureViews(ViewCollection $viewCollection): void
    {
        if (! $this->canView()) {
            return;
        }

        foreach ($this->configurators as $configurator) {
            $configurator->configure($viewCollection);
        }
    }

    #[\Override]
    public function getSecurityContexts(): array
    {
        return [
            'Sulu' => [
                HiveAdminKeys::SECURITY_GROUP => [
                    FormAdminPermissions::SECURITY_CONTEXT => [
                        PermissionTypes::VIEW,
                        PermissionTypes::ADD,
                        PermissionTypes::EDIT,
                        PermissionTypes::DELETE,
                        PermissionTypes::SECURITY,
                    ],
                ],
            ],
        ];
    }

    private function canView(): bool
    {
        return $this->securityChecker->hasPermission(FormAdminPermissions::SECURITY_CONTEXT, PermissionTypes::VIEW);
    }
}
