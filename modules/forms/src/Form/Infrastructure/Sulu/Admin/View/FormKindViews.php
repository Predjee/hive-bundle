<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Infrastructure\Sulu\Admin\View;

use Sulu\Bundle\AdminBundle\Admin\View\ToolbarAction;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderFactoryInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ViewCollection;
use Yiggle\Hive\Form\Application\Admin\FormAdminKeys;
use Yiggle\Hive\Form\Application\Admin\FormKindScreens;
use Yiggle\Hive\Form\Application\Kind\FormKindInterface;
use Yiggle\Hive\Form\Application\Kind\FormKindNavigation;
use Yiggle\Hive\Form\Application\Kind\FormKindRegistry;
use Yiggle\Hive\Form\Application\Kind\FormKindWithScreenInterface;

/**
 * A list and an add view per form kind with a navigation item of its own; editing uses the form's own views.
 *
 * @internal
 */
final readonly class FormKindViews implements FormViewConfiguratorInterface
{
    public function __construct(
        private ViewBuilderFactoryInterface $viewBuilderFactory,
        private FormsWorkspace $workspace,
        private FormKindRegistry $kinds,
    ) {
    }

    /**
     * @return array<string, FormKindNavigation>
     */
    public function navigations(): array
    {
        return array_filter(array_map(static fn (FormKindInterface $kind): ?FormKindNavigation => $kind->navigation(), $this->kinds->all()));
    }

    #[\Override]
    public function configure(ViewCollection $views): void
    {
        foreach (array_intersect_key($this->kinds->all(), $this->navigations()) as $key => $kind) {
            $this->addList($views, $key, $kind);
            $this->addAdd($views, $key, $kind instanceof FormKindWithScreenInterface ? FormKindScreens::editView($key) : FormAdminKeys::EDIT_VIEW);
        }
    }

    private function addList(ViewCollection $views, string $key, FormKindInterface $kind): void
    {
        if (! $kind instanceof FormKindWithScreenInterface) {
            $views->add($this->list($key, $kind, FormKindScreens::listView($key), '/form-kinds/' . $key));

            return;
        }
        $edit = FormKindScreens::editView($key);
        $views->add($this->list($key, $kind, FormKindScreens::allView($key), '/form-kinds/' . $key . '/all')->setOption('editView', $edit));
        $views->add($this->list($key, $kind, FormKindScreens::listView($key), '/form-kinds/' . $key)->setOption('editView', $edit)->setOption('opensOnly', true));
    }

    private function list(string $key, FormKindInterface $kind, string $view, string $path): ViewBuilderInterface
    {
        return $this->workspace->view($view, $path, $kind->label(), FormKindScreens::addView($key), $key, $kind->navigation());
    }

    private function addAdd(ViewCollection $views, string $key, string $editView): void
    {
        $views->add(
            $this->viewBuilderFactory
                ->createViewBuilder(FormKindScreens::addView($key), '/form-kinds/' . $key . '/add', 'sulu_admin.resource_tabs')
                ->setOption('resourceKey', FormAdminKeys::RESOURCE_KEY)
                ->setOption('backView', FormKindScreens::listView($key))
        );
        $views->add(
            $this->viewBuilderFactory
                ->createFormViewBuilder(FormKindScreens::addView($key) . '.details', '/details')
                ->setResourceKey(FormAdminKeys::RESOURCE_KEY)
                ->setFormKey(FormAdminKeys::FORM_ADD_OF_KIND)
                ->setTabTitle('yiggle_hive.form.tabs.settings')
                ->addRequestParameters([
                    'kind' => $key,
                ])
                ->addToolbarActions([new ToolbarAction('sulu_admin.save')])
                ->setEditView($editView)
                ->setParent(FormKindScreens::addView($key))
        );
    }
}
