<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Infrastructure\Sulu\Admin\View;

use Sulu\Bundle\AdminBundle\Admin\View\ToolbarAction;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderFactoryInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ViewCollection;
use Yiggle\Hive\Form\Application\Admin\FormAdminKeys;

/**
 * The list of forms and adding a new one.
 *
 * @internal
 */
final readonly class FormListViews implements FormViewConfiguratorInterface
{
    public function __construct(
        private ViewBuilderFactoryInterface $viewBuilderFactory,
        private FormsWorkspace $workspace,
    ) {
    }

    #[\Override]
    public function configure(ViewCollection $views): void
    {
        $views->add($this->workspace->view(FormAdminKeys::LIST_VIEW, '/hive/forms', 'yiggle_hive.form.forms', FormAdminKeys::ADD_VIEW));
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
