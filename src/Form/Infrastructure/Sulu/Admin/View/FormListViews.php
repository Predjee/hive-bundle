<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Infrastructure\Sulu\Admin\View;

use Sulu\Bundle\AdminBundle\Admin\View\ToolbarAction;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderFactoryInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ViewCollection;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Yiggle\Hive\Form\Application\Admin\FormAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\EmptyListState;

/**
 * The list of forms and adding a new one.
 *
 * @internal
 */
final readonly class FormListViews implements FormViewConfiguratorInterface
{
    public function __construct(
        private ViewBuilderFactoryInterface $viewBuilderFactory,
        private FormPermissionsCheck $permissions,
    ) {
    }

    #[\Override]
    public function configure(ViewCollection $views): void
    {
        $views->add(
            $this->viewBuilderFactory
                ->createListViewBuilder(FormAdminKeys::LIST_VIEW, '/hive/forms')
                ->setResourceKey(FormAdminKeys::RESOURCE_KEY)
                ->setListKey(FormAdminKeys::LIST_KEY)
                ->setTitle('yiggle_hive.form.forms')
                ->addListAdapters([EmptyListState::ADAPTER])
                ->addAdapterOptions($this->permissions->emptyFormList()->adapterOptions())
                ->addToolbarActions($this->permissions->actions([
                    PermissionTypes::ADD => 'sulu_admin.add',
                    PermissionTypes::DELETE => 'sulu_admin.delete',
                ]))
                ->setAddView(FormAdminKeys::ADD_VIEW)
                ->setEditView(FormAdminKeys::EDIT_VIEW)
        );
        $this->addAdd($views);
    }

    private function addAdd(ViewCollection $views): void
    {
        $views->add(
            $this->viewBuilderFactory
                ->createViewBuilder(FormAdminKeys::ADD_VIEW, '/forms/add', 'sulu_admin.resource_tabs')
                ->setOption('resourceKey', FormAdminKeys::RESOURCE_KEY)
                ->setOption('backView', FormAdminKeys::LIST_VIEW)
        );

        $views->add(
            $this->viewBuilderFactory
                ->createFormViewBuilder(FormAdminKeys::ADD_VIEW . '.details', '/details')
                ->setResourceKey(FormAdminKeys::RESOURCE_KEY)
                ->setFormKey(FormAdminKeys::FORM_ADD)
                ->setTabTitle('yiggle_hive.form.tabs.settings')
                ->addToolbarActions([new ToolbarAction('sulu_admin.save')])
                ->setEditView(FormAdminKeys::EDIT_VIEW)
                ->setParent(FormAdminKeys::ADD_VIEW)
        );
    }
}
