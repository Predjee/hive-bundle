<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Infrastructure\Sulu\Security;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Yiggle\Hive\Ordering\Application\Refund\MoneyOfOrdersInterface;
use Yiggle\Hive\Ticket\Application\Admin\NewsRightsInterface;
use Yiggle\Hive\Ticket\Application\Admin\TicketAdminKeys;
use Yiggle\Hive\Ticket\Application\News\MoneyOfTicketsInterface;

/**
 * Money goes back with the right to refund an order, not with a right on tickets.
 *
 * @internal
 */
final readonly class NewsRights implements NewsRightsInterface
{
    public function __construct(
        private SecurityCheckerInterface $security,
        private ?MoneyOfTicketsInterface $money = null,
    ) {
    }

    #[\Override]
    public function mayCallOff(): bool
    {
        return $this->security->hasPermission(TicketAdminKeys::EVENTS_CONTEXT, PermissionTypes::DELETE);
    }

    #[\Override]
    public function mayGiveBack(): bool
    {
        return $this->money !== null && $this->security->hasPermission(MoneyOfOrdersInterface::SECURITY_CONTEXT, PermissionTypes::EDIT);
    }
}
