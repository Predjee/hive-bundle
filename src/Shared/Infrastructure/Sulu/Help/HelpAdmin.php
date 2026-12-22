<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Sulu\Help;

use Sulu\Bundle\AdminBundle\Admin\Admin;
use Sulu\Bundle\AdminBundle\Admin\View\ToolbarAction;
use Sulu\Bundle\AdminBundle\Admin\View\ViewCollection;
use Yiggle\Hive\Shared\Application\Admin\Help\HelpFacts;

/**
 * Hangs the Help button on screens the other admins registered, so their admin classes stay as they are. Runs after
 * them; a screen the user may not open is not registered, and gets no button.
 *
 * @internal
 */
final class HelpAdmin extends Admin
{
    public const string TOOLBAR_ACTION = 'yiggle_hive.help';

    public function __construct(
        private readonly HelpFacts $help,
    ) {
    }

    #[\Override]
    public static function getPriority(): int
    {
        return -1024;
    }

    #[\Override]
    public function configureViews(ViewCollection $viewCollection): void
    {
        foreach (array_keys($this->help->views()) as $name) {
            if (! $viewCollection->has($name)) {
                continue;
            }
            $builder = $viewCollection->get($name);
            $actions = $builder->getView()->getOption('toolbarActions');
            $builder->setOption('toolbarActions', [
                ...\is_array($actions) ? $actions : [],
                new ToolbarAction(self::TOOLBAR_ACTION, [
                    'view' => $name,
                ]),
            ]);
        }
    }
}
