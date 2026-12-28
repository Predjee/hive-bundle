<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;

/**
 * With `catalog.approval` editors prepare changes, and who may publish puts them live.
 *
 * @internal
 */
final readonly class ProductPublishing
{
    public function __construct(
        private SecurityCheckerInterface $security,
        private TranslatorInterface $translator,
        #[Autowire(param: 'yiggle_hive.catalog.approval')]
        private bool $needsApproval = false,
    ) {
    }

    public function isAllowed(): bool
    {
        return ! $this->needsApproval || $this->security->hasPermission(CatalogAdminKeys::PRODUCTS_SECURITY_CONTEXT, PermissionTypes::LIVE);
    }

    public function mayEdit(): bool
    {
        return $this->security->hasPermission(CatalogAdminKeys::PRODUCTS_SECURITY_CONTEXT, PermissionTypes::EDIT);
    }

    #[AsEventListener]
    public function onController(ControllerEvent $event): void
    {
        if ($event->getAttributes(ChangesLiveProducts::class) !== [] && ! $this->isAllowed()) {
            throw new AccessDeniedHttpException($this->translator->trans('yiggle_hive.catalog.draft.not_allowed', [], 'admin'));
        }
    }
}
