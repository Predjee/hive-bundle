<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Infrastructure\Sulu\Admin\View;

use Sulu\Bundle\AdminBundle\Admin\View\ToolbarAction;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Yiggle\Hive\Form\Application\Admin\FormAdminPermissions;
use Yiggle\Hive\Shared\Application\Admin\EmptyListState;

/**
 * What the current user may do with forms, as the views need it: the toolbar actions they offer and the empty list.
 *
 * @internal
 */
final readonly class FormPermissionsCheck
{
    public function __construct(
        private SecurityCheckerInterface $securityChecker,
    ) {
    }

    public function may(string $permission): bool
    {
        return $this->securityChecker->hasPermission(FormAdminPermissions::SECURITY_CONTEXT, $permission);
    }

    /**
     * So a view-only user is not offered a button that would fail.
     *
     * @param array<string, string> $actionsByPermission
     *
     * @return list<ToolbarAction>
     */
    public function actions(array $actionsByPermission): array
    {
        $actions = [];
        foreach ($actionsByPermission as $permission => $action) {
            if ($this->may($permission)) {
                $actions[] = new ToolbarAction($action);
            }
        }

        return $actions;
    }

    public function emptyFormList(): EmptyListState
    {
        return new EmptyListState(
            'yiggle_hive.form.list_empty',
            'yiggle_hive.form.list_empty_next',
            $this->may(PermissionTypes::ADD) ? 'yiggle_hive.form.list_add_first' : null,
        );
    }
}
