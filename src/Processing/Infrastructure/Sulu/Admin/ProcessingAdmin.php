<?php

declare(strict_types=1);

namespace Yiggle\Hive\Processing\Infrastructure\Sulu\Admin;

use Sulu\Bundle\AdminBundle\Admin\Admin;
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItem;
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItemCollection;
use Sulu\Bundle\AdminBundle\Admin\View\ToolbarAction;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderFactoryInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ViewCollection;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Yiggle\Hive\Processing\Application\Admin\ProcessingAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\EmptyListState;
use Yiggle\Hive\Shared\Application\Admin\HiveAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\NavigationPositions;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;

/**
 * @internal
 */
#[AutoconfigureTag('sulu.admin')]
final class ProcessingAdmin extends Admin
{
    public function __construct(
        private readonly ViewBuilderFactoryInterface $viewBuilderFactory,
        private readonly SecurityCheckerInterface $securityChecker,
    ) {
    }

    // Keeps its permissions in their place in the role editor.
    #[\Override]
    public static function getPriority(): int
    {
        return 5;
    }

    #[\Override]
    public function configureNavigationItems(NavigationItemCollection $navigationItemCollection): void
    {
        if (! $this->canView()) {
            return;
        }

        $item = new NavigationItem('yiggle_hive.processing.navigation');
        $item->setPosition(NavigationPositions::PROCESSING);
        $item->setView(ProcessingAdminKeys::VIEW);
        $navigationItemCollection->get(HiveAdminKeys::NAVIGATION_SETTINGS)->addChild($item);
    }

    // Outside the /hive path, so the forms item is not marked active on the dashboard.
    #[\Override]
    public function configureViews(ViewCollection $viewCollection): void
    {
        if (! $this->canView()) {
            return;
        }

        $viewCollection->add(
            $this->viewBuilderFactory
                ->createViewBuilder(ProcessingAdminKeys::VIEW, '/form-processing', 'sulu_admin.tabs')
        );

        $viewCollection->add(
            $this->viewBuilderFactory
                ->createViewBuilder(ProcessingAdminKeys::VIEW . '.overview', '/overview', ProcessingAdminKeys::OVERVIEW_VIEW_TYPE)
                ->setOption('tabTitle', 'yiggle_hive.processing.tabs.overview')
                ->setParent(ProcessingAdminKeys::VIEW)
        );

        $viewCollection->add($this->list('failed', ProcessingAdminKeys::RESOURCE_KEY_FAILED_MESSAGES, ProcessingAdminKeys::LIST_KEY_FAILED_MESSAGES, $this->failedActions(), EmptyListState::allClear('yiggle_hive.processing.failed_empty', 'yiggle_hive.processing.failed_empty_next')));
        $viewCollection->add($this->list('unconfirmed', ProcessingAdminKeys::RESOURCE_KEY_UNCONFIRMED, ProcessingAdminKeys::LIST_KEY_UNCONFIRMED, $this->securityChecker->hasPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)
            ? [new ToolbarAction('yiggle_hive.resend_confirmation')]
            : [], EmptyListState::allClear('yiggle_hive.processing.unconfirmed_empty', 'yiggle_hive.processing.unconfirmed_empty_next')));
    }

    /**
     * @return list<ToolbarAction>
     */
    private function failedActions(): array
    {
        $actions = [];
        if ($this->securityChecker->hasPermission(ProcessingAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)) {
            $actions[] = new ToolbarAction('yiggle_hive.retry_failed_message');
        }
        if ($this->securityChecker->hasPermission(ProcessingAdminKeys::SECURITY_CONTEXT, PermissionTypes::DELETE)) {
            $actions[] = new ToolbarAction('sulu_admin.delete');
        }

        return $actions;
    }

    /**
     * A tab with a short list.
     *
     * @param list<ToolbarAction> $actions
     */
    private function list(string $tab, string $resourceKey, string $listKey, array $actions, EmptyListState $empty): ViewBuilderInterface
    {
        return $this->viewBuilderFactory
            ->createListViewBuilder(ProcessingAdminKeys::VIEW . '.' . $tab, '/' . $tab)
            ->setResourceKey($resourceKey)
            ->setListKey($listKey)
            ->setTabTitle('yiggle_hive.processing.tabs.' . $tab)
            ->addListAdapters([EmptyListState::ADAPTER])
            ->addAdapterOptions($empty->adapterOptions())
            ->addToolbarActions($actions)
            ->disableSearching()
            ->disablePagination()
            ->disableColumnOptions()
            ->setParent(ProcessingAdminKeys::VIEW);
    }

    #[\Override]
    public function getSecurityContexts(): array
    {
        return [
            'Sulu' => [
                HiveAdminKeys::SECURITY_GROUP => [
                    ProcessingAdminKeys::SECURITY_CONTEXT => [
                        PermissionTypes::VIEW,
                        PermissionTypes::EDIT,
                        PermissionTypes::DELETE,
                    ],
                ],
            ],
        ];
    }

    private function canView(): bool
    {
        return $this->securityChecker->hasPermission(ProcessingAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW);
    }
}
