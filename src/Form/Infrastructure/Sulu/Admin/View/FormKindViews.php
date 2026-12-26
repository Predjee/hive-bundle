<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Infrastructure\Sulu\Admin\View;

use Sulu\Bundle\AdminBundle\Admin\View\ToolbarAction;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderFactoryInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ViewCollection;
use Yiggle\Hive\Form\Application\Admin\FormAdminKeys;
use Yiggle\Hive\Form\Application\Kind\FormKindInterface;
use Yiggle\Hive\Form\Application\Kind\FormKindNavigation;
use Yiggle\Hive\Form\Application\Kind\FormKindRegistry;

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

    public static function listView(string $key): string
    {
        return FormAdminKeys::LIST_VIEW . '.kind.' . $key;
    }

    public static function addView(string $key): string
    {
        return FormAdminKeys::ADD_VIEW . '.kind.' . $key;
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
            $this->addAdd($views, $key);
        }
    }

    private function addList(ViewCollection $views, string $key, FormKindInterface $kind): void
    {
        $views->add($this->workspace->view(self::listView($key), '/form-kinds/' . $key, $kind->label(), self::addView($key), $key));
    }

    private function addAdd(ViewCollection $views, string $key): void
    {
        $views->add(
            $this->viewBuilderFactory
                ->createViewBuilder(self::addView($key), '/form-kinds/' . $key . '/add', 'sulu_admin.resource_tabs')
                ->setOption('resourceKey', FormAdminKeys::RESOURCE_KEY)
                ->setOption('backView', self::listView($key))
        );
        $views->add(
            $this->viewBuilderFactory
                ->createFormViewBuilder(self::addView($key) . '.details', '/details')
                ->setResourceKey(FormAdminKeys::RESOURCE_KEY)
                ->setFormKey(FormAdminKeys::FORM_ADD_OF_KIND)
                ->setTabTitle('yiggle_hive.form.tabs.settings')
                ->addRequestParameters([
                    'kind' => $key,
                ])
                ->addToolbarActions([new ToolbarAction('sulu_admin.save')])
                ->setEditView(FormAdminKeys::EDIT_VIEW)
                ->setParent(self::addView($key))
        );
    }
}
