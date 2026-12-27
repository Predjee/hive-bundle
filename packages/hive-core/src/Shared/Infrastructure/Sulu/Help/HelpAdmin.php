<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Sulu\Help;

use Sulu\Bundle\AdminBundle\Admin\Admin;
use Sulu\Bundle\AdminBundle\Admin\View\ToolbarAction;
use Sulu\Bundle\AdminBundle\Admin\View\ViewCollection;
use Yiggle\Hive\Shared\Infrastructure\Sulu\Admin\HiveViews;
use Yiggle\Hive\Shared\Infrastructure\Sulu\Admin\ToolbarOrder;

/**
 * Hangs the Help button on every Hive screen and puts each screen's toolbar in the one order of `ToolbarOrder`, so
 * the other admin classes stay as they are. Runs after them; a screen the user may not open is not registered, and
 * gets no button.
 *
 * @internal
 */
final class HelpAdmin extends Admin
{
    public const string TOOLBAR_ACTION = ToolbarOrder::HELP_ACTION;

    #[\Override]
    public static function getPriority(): int
    {
        return -1024;
    }

    #[\Override]
    public function configureViews(ViewCollection $viewCollection): void
    {
        foreach (HiveViews::in($viewCollection) as $name => $builder) {
            $actions = $builder->getView()->getOption('toolbarActions');
            $actions = array_values(array_filter(
                \is_array($actions) ? $actions : [],
                static fn (mixed $action): bool => ! $action instanceof ToolbarAction || $action->getType() !== self::TOOLBAR_ACTION,
            ));
            $builder->setOption('toolbarActions', ToolbarOrder::sorted([...$actions, new ToolbarAction(self::TOOLBAR_ACTION, [
                'view' => $name,
            ])]));
        }
    }
}
