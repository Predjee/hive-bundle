<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Infrastructure\Sulu\Admin;

use Sulu\Bundle\AdminBundle\Admin\Admin;
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItem;
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItemCollection;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderFactoryInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ViewCollection;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Yiggle\Hive\Form\Application\Admin\FormAdminPermissions;
use Yiggle\Hive\Shared\Application\Admin\HiveAdminKeys;
use Yiggle\Hive\Ticket\Application\Admin\TicketAdminKeys;

/**
 * *Tickets*. Its own permission, so who arranges the doors needs no other. Whoever stands at one needs no account at all.
 *
 * @internal
 */
final class TicketAdmin extends Admin
{
    /**
     * After the forms.
     */
    private const int POSITION = 36;

    public function __construct(
        private readonly SecurityCheckerInterface $securityChecker,
        private readonly ViewBuilderFactoryInterface $views,
    ) {
    }

    /**
     * After the forms, which orders the permissions in the role editor.
     */
    #[\Override]
    public static function getPriority(): int
    {
        return 2;
    }

    #[\Override]
    public function configureNavigationItems(NavigationItemCollection $navigationItemCollection): void
    {
        if ($this->can(PermissionTypes::VIEW)) {
            $tickets = new NavigationItem(TicketAdminKeys::NAVIGATION);
            $tickets->setIcon('su-ticket');
            $tickets->setPosition(self::POSITION);
            $tickets->setView(TicketAdminKeys::LIST_VIEW);
            $tickets->setChildViews([TicketAdminKeys::DOOR_VIEW, TicketAdminKeys::EVENT_VIEW, TicketAdminKeys::NEW_VIEW, TicketAdminKeys::NEWS_VIEW, TicketAdminKeys::PLANNING_VIEW, TicketAdminKeys::SALES_VIEW]);
            $navigationItemCollection->add($tickets);
        }
    }

    #[\Override]
    public function configureViews(ViewCollection $viewCollection): void
    {
        if ($this->can(PermissionTypes::VIEW)) {
            $viewCollection->add($this->views->createViewBuilder(TicketAdminKeys::LIST_VIEW, '/tickets', TicketAdminKeys::LIST_VIEW_TYPE)
                ->setOption('setsUp', $this->setsUp(PermissionTypes::EDIT))
                ->setOption('scans', $this->can(PermissionTypes::EDIT)));
        }
        if ($this->can(PermissionTypes::VIEW) && $this->can(PermissionTypes::EDIT)) {
            $viewCollection->add($this->views->createViewBuilder(TicketAdminKeys::DOOR_VIEW, '/tickets/:id', TicketAdminKeys::DOOR_VIEW_TYPE)
                ->setOption('sells', $this->can(PermissionTypes::ADD))
                ->setOption('setsUp', $this->setsUp(PermissionTypes::EDIT)));
        }
        if ($this->setsUp(PermissionTypes::EDIT)) {
            $viewCollection->add($this->views->createViewBuilder(TicketAdminKeys::NEW_VIEW, '/ticket-events/new', TicketAdminKeys::EVENT_VIEW_TYPE));
            $viewCollection->add($this->views->createViewBuilder(TicketAdminKeys::PLANNING_VIEW, '/ticket-events/:id/planning', TicketAdminKeys::PLANNING_VIEW_TYPE));
            $viewCollection->add($this->views->createViewBuilder(TicketAdminKeys::SALES_VIEW, '/ticket-events/:id/sales', TicketAdminKeys::SALES_VIEW_TYPE));
            $viewCollection->add($this->views->createViewBuilder(TicketAdminKeys::NEWS_VIEW, '/ticket-events/:id/news', TicketAdminKeys::NEWS_VIEW_TYPE));
            $viewCollection->add($this->views->createViewBuilder(TicketAdminKeys::EVENT_VIEW, '/ticket-events/:id', TicketAdminKeys::EVENT_VIEW_TYPE)
                ->setOption('removes', $this->setsUp(PermissionTypes::DELETE))
                ->setOption('makesForms', $this->securityChecker->hasPermission(FormAdminPermissions::SECURITY_CONTEXT, PermissionTypes::ADD)));
        }
    }

    #[\Override]
    public function getSecurityContexts(): array
    {
        return [
            'Sulu' => [
                HiveAdminKeys::SECURITY_GROUP => [
                    TicketAdminKeys::SECURITY_CONTEXT => [PermissionTypes::VIEW, PermissionTypes::ADD, PermissionTypes::EDIT, PermissionTypes::DELETE],
                    TicketAdminKeys::EVENTS_CONTEXT => [PermissionTypes::VIEW, PermissionTypes::EDIT, PermissionTypes::DELETE],
                ],
            ],
        ];
    }

    private function can(string $permission): bool
    {
        return $this->securityChecker->hasPermission(TicketAdminKeys::SECURITY_CONTEXT, $permission);
    }

    private function setsUp(string $permission): bool
    {
        return $this->securityChecker->hasPermission(TicketAdminKeys::EVENTS_CONTEXT, $permission);
    }
}
