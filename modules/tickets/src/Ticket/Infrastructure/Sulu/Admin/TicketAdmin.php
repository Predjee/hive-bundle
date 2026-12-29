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
use Yiggle\Hive\Shared\Application\Admin\HiveAdminKeys;
use Yiggle\Hive\Ticket\Application\Admin\TicketAdminKeys;

/**
 * *Tickets*. Its own permission, so a volunteer at the door needs no other: they see names and tickets, no answers and no amounts paid.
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
            $tickets->setChildViews([TicketAdminKeys::DOOR_VIEW]);
            $navigationItemCollection->add($tickets);
        }
    }

    #[\Override]
    public function configureViews(ViewCollection $viewCollection): void
    {
        if ($this->can(PermissionTypes::VIEW)) {
            $viewCollection->add($this->views->createViewBuilder(TicketAdminKeys::LIST_VIEW, '/tickets', TicketAdminKeys::LIST_VIEW_TYPE));
            $viewCollection->add($this->views->createViewBuilder(TicketAdminKeys::DOOR_VIEW, '/tickets/:id', TicketAdminKeys::DOOR_VIEW_TYPE)
                ->setOption('letsIn', $this->can(PermissionTypes::EDIT))
                ->setOption('blocks', $this->can(PermissionTypes::DELETE)));
        }
    }

    #[\Override]
    public function getSecurityContexts(): array
    {
        return [
            'Sulu' => [
                HiveAdminKeys::SECURITY_GROUP => [
                    TicketAdminKeys::SECURITY_CONTEXT => [PermissionTypes::VIEW, PermissionTypes::EDIT, PermissionTypes::DELETE],
                ],
            ],
        ];
    }

    private function can(string $permission): bool
    {
        return $this->securityChecker->hasPermission(TicketAdminKeys::SECURITY_CONTEXT, $permission);
    }
}
