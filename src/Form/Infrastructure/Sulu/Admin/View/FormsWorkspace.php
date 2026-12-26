<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Infrastructure\Sulu\Admin\View;

use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderFactoryInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderInterface;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Yiggle\Hive\Form\Application\Admin\FormAdminKeys;
use Yiggle\Hive\Form\Application\Kind\FormKindNavigation;

/**
 * The forms as a Hive workspace: search, one row per form with its status and places, and a row opens the form.
 * All forms and the list of each form kind share it.
 *
 * @internal
 */
final readonly class FormsWorkspace
{
    public function __construct(
        private ViewBuilderFactoryInterface $viewBuilderFactory,
        private FormPermissionsCheck $permissions,
    ) {
    }

    /**
     * @param string|null $kind only the forms of this kind
     */
    public function view(string $name, string $path, string $title, string $addView, ?string $kind = null, ?FormKindNavigation $navigation = null): ViewBuilderInterface
    {
        return $this->viewBuilderFactory
            ->createViewBuilder($name, $path, FormAdminKeys::LIST_VIEW_TYPE)
            ->setOption('title', $title)
            ->setOption('kind', $kind)
            ->setOption('emptyTitle', $navigation?->emptyTitle)
            ->setOption('emptyText', $navigation?->emptyText)
            ->setOption('addView', $this->permissions->may(PermissionTypes::ADD) ? $addView : null)
            ->setOption('editView', FormAdminKeys::EDIT_VIEW);
    }
}
