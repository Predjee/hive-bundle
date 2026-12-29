<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Infrastructure\Sulu\Admin\View;

use Sulu\Bundle\AdminBundle\Admin\View\ToolbarAction;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderFactoryInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ViewCollection;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Yiggle\Hive\Form\Application\Admin\FormAdminKeys;
use Yiggle\Hive\Form\Application\Admin\Settings\FormSettingsTab;
use Yiggle\Hive\Shared\Application\Admin\HiveAdminKeys;

/**
 * The tabs of a form: settings, overview, steps and emails.
 *
 * @internal
 */
final readonly class FormEditTabs implements FormViewConfiguratorInterface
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
                ->createViewBuilder(FormAdminKeys::EDIT_VIEW, '/forms/:id', 'sulu_admin.resource_tabs')
                ->setOption('resourceKey', FormAdminKeys::RESOURCE_KEY)
                ->setOption('backView', FormAdminKeys::LIST_VIEW)
                ->setOption('titleProperty', 'title')
        );
        $this->addSettings($views);
        $this->addOverview($views);
        $this->addSteps($views);
        $this->addEmails($views);
    }

    // Our own settings document. It takes Sulu's form toolbar actions; save is drawn by the document.
    private function addSettings(ViewCollection $views): void
    {
        $views->add(
            $this->viewBuilderFactory
                ->createViewBuilder(FormAdminKeys::EDIT_VIEW . '.details', '/details', HiveAdminKeys::SETTINGS_DOCUMENT_VIEW_TYPE)
                ->setOption('tabTitle', 'yiggle_hive.form.tabs.settings')
                ->setOption('tabOrder', FormAdminKeys::TAB_SETTINGS)
                ->setOption('resourceKey', FormAdminKeys::RESOURCE_KEY)
                ->setOption('formKey', FormSettingsTab::formKey(FormSettingsTab::SETTINGS))
                ->setOption('toolbarActions', [...$this->permissions->actions([
                    PermissionTypes::EDIT => 'sulu_admin.save',
                    PermissionTypes::ADD => 'yiggle_hive.copy_form',
                    PermissionTypes::DELETE => 'sulu_admin.delete',
                ]), new ToolbarAction('yiggle_hive.form_preview')])
                // What can be chosen depends on the questions of the form, such as a place or a ticket for each participant.
                ->setOption('routerAttributesToFormMetadata', ['id'])
                ->setParent(FormAdminKeys::EDIT_VIEW)
        );
    }

    // Read only: no toolbar actions, the tabs it links to save their own data.
    private function addOverview(ViewCollection $views): void
    {
        $views->add(
            $this->viewBuilderFactory
                ->createViewBuilder(FormAdminKeys::OVERVIEW_VIEW, '/overview', FormAdminKeys::OVERVIEW_VIEW_TYPE)
                ->setOption('tabTitle', 'yiggle_hive.form.tabs.overview')
                ->setOption('tabOrder', FormAdminKeys::TAB_OVERVIEW)
                ->setOption('resourceKey', FormAdminKeys::RESOURCE_KEY)
                ->setParent(FormAdminKeys::EDIT_VIEW)
        );
    }

    private function addSteps(ViewCollection $views): void
    {
        $views->add(
            $this->viewBuilderFactory
                ->createFormViewBuilder(FormAdminKeys::EDIT_VIEW . '.steps', '/steps')
                ->setResourceKey(FormAdminKeys::RESOURCE_KEY)
                ->setFormKey(FormAdminKeys::FORM_STEPS)
                ->addRouterAttributesToFormMetadata(['id'])
                ->setTabTitle('yiggle_hive.form.tabs.steps')
                ->setTabOrder(FormAdminKeys::TAB_STEPS)
                ->addToolbarActions([...$this->permissions->actions([
                    PermissionTypes::EDIT => 'yiggle_hive.form_save_bar',
                    PermissionTypes::ADD => 'yiggle_hive.copy_form',
                    PermissionTypes::DELETE => 'sulu_admin.delete',
                ]), new ToolbarAction('yiggle_hive.form_preview'), ...$this->permissions->actions([
                    PermissionTypes::EDIT => 'yiggle_hive.form_versions',
                ])])
                ->setParent(FormAdminKeys::EDIT_VIEW)
        );
    }

    // The email fields to send the confirmation to are read from the form, hence the id on the requests.
    private function addEmails(ViewCollection $views): void
    {
        $views->add(
            $this->viewBuilderFactory
                ->createViewBuilder(FormAdminKeys::EDIT_VIEW . '.email', '/email', HiveAdminKeys::SETTINGS_DOCUMENT_VIEW_TYPE)
                ->setOption('tabTitle', 'yiggle_hive.form.tabs.email')
                ->setOption('tabOrder', FormAdminKeys::TAB_EMAILS)
                ->setOption('resourceKey', FormAdminKeys::RESOURCE_KEY)
                ->setOption('formKey', FormSettingsTab::formKey(FormSettingsTab::EMAILS))
                ->setOption('toolbarActions', [
                    ...$this->permissions->actions([
                        PermissionTypes::EDIT => 'sulu_admin.save',
                    ]),
                    new ToolbarAction('yiggle_hive.form_preview'),
                    new ToolbarAction('yiggle_hive.mail_preview'),
                    ...$this->permissions->actions([
                        PermissionTypes::ADD => 'yiggle_hive.test_mail',
                        PermissionTypes::DELETE => 'sulu_admin.delete',
                    ]),
                ])
                ->setOption('routerAttributesToFormRequest', ['id'])
                ->setOption('routerAttributesToFormMetadata', ['id'])
                ->setParent(FormAdminKeys::EDIT_VIEW)
        );
    }
}
