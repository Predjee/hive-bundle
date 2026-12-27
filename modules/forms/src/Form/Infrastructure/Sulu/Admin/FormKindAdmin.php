<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Infrastructure\Sulu\Admin;

use Sulu\Bundle\AdminBundle\Admin\Admin;
use Sulu\Bundle\AdminBundle\Admin\View\ToolbarAction;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderFactoryInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ViewCollection;
use Yiggle\Hive\Form\Application\Admin\FormAdminKeys;
use Yiggle\Hive\Form\Application\Admin\FormKindScreens;
use Yiggle\Hive\Form\Application\Kind\FormKindRegistry;
use Yiggle\Hive\Form\Application\Kind\FormKindWithScreenInterface;
use Yiggle\Hive\Form\Infrastructure\Sulu\Admin\View\CopiedTab;

/**
 * The screen of a kind of form that is no form to an editor, such as the checkout: the tabs it names, under its own menu item.
 *
 * @internal
 */
final class FormKindAdmin extends Admin
{
    /**
     * Only for forms that visitors get by a block or link; of these there is one per language.
     */
    private const string COPY = 'yiggle_hive.copy_form';

    public function __construct(
        private readonly ViewBuilderFactoryInterface $views,
        private readonly FormKindRegistry $kinds,
    ) {
    }

    /**
     * After every admin that adds a tab to a form.
     */
    #[\Override]
    public static function getPriority(): int
    {
        return -10;
    }

    #[\Override]
    public function configureViews(ViewCollection $viewCollection): void
    {
        if (! $viewCollection->has(FormAdminKeys::EDIT_VIEW)) {
            return;
        }
        foreach ($this->kinds->all() as $key => $kind) {
            $tabs = array_values(array_filter($kind instanceof FormKindWithScreenInterface ? $kind->screenTabs() : [], static fn (string $tab): bool => $viewCollection->has(FormAdminKeys::EDIT_VIEW . '.' . $tab)));
            if ($tabs === []) {
                continue;
            }
            $edit = FormKindScreens::editView($key);
            $viewCollection->add($this->views->createViewBuilder($edit, '/' . $key . '/:id', 'sulu_admin.resource_tabs')
                ->setOption('resourceKey', FormAdminKeys::RESOURCE_KEY)
                ->setOption('backView', FormKindScreens::allView($key)));
            foreach ($tabs as $order => $tab) {
                $viewCollection->add(self::copy($viewCollection->get(FormAdminKeys::EDIT_VIEW . '.' . $tab), $edit, $edit . '.' . $tab)->setOption('tabOrder', $order + 1));
            }
        }
    }

    private static function copy(ViewBuilderInterface $tab, string $parent, string $name): CopiedTab
    {
        $copy = new CopiedTab($tab, $name, $parent);
        $actions = $tab->getView()->getOption('toolbarActions');
        if (\is_array($actions)) {
            $copy->setOption('toolbarActions', array_values(array_filter($actions, static fn (mixed $action): bool => ! $action instanceof ToolbarAction || $action->getType() !== self::COPY)));
        }

        return $copy;
    }
}
