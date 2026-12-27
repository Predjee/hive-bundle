<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Infrastructure\Sulu\Admin\View;

use Sulu\Bundle\AdminBundle\Admin\View\ToolbarAction;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderFactoryInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ViewCollection;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Yiggle\Hive\Form\Application\Admin\FormAdminKeys;

/**
 * As on pages: a form without permissions of its own follows the roles.
 *
 * @internal
 */
final readonly class FormPermissionsView implements FormViewConfiguratorInterface
{
    public const string VIEW = FormAdminKeys::EDIT_VIEW . '.permissions';

    public function __construct(
        private ViewBuilderFactoryInterface $viewBuilderFactory,
        private FormPermissionsCheck $permissions,
    ) {
    }

    #[\Override]
    public function configure(ViewCollection $views): void
    {
        if (! $this->permissions->may(PermissionTypes::SECURITY)) {
            return;
        }

        $views->add(
            $this->viewBuilderFactory
                ->createFormViewBuilder(self::VIEW, '/permissions')
                ->setResourceKey('permissions')
                ->setFormKey('permission_details')
                ->addRequestParameters([
                    'resourceKey' => FormAdminKeys::RESOURCE_KEY,
                ])
                ->setTabTitle('sulu_security.permissions')
                ->setTabOrder(FormAdminKeys::TAB_PERMISSIONS)
                ->addToolbarActions([new ToolbarAction('sulu_admin.save')])
                ->setTitleVisible(true)
                ->setParent(FormAdminKeys::EDIT_VIEW)
        );
    }
}
