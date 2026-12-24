<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Admin;

use PHPUnit\Framework\Assert;
use Sulu\Bundle\AdminBundle\Admin\View\ToolbarAction;
use Sulu\Bundle\AdminBundle\Admin\View\View;
use Symfony\Component\Translation\TranslatorBagInterface;
use Yiggle\Hive\Shared\Application\Admin\Help\HelpIntro;
use Yiggle\Hive\Shared\Infrastructure\Sulu\Admin\ToolbarOrder;

/**
 * What every Hive screen a kernel registers must have: Help last in its toolbar, the toolbar in the one order, and a
 * sentence saying what it is for in English and Dutch.
 */
final class HiveScreensAssertions
{
    private const array CONTAINERS = ['sulu_admin.resource_tabs', 'sulu_admin.tabs'];

    private function __construct()
    {
    }

    /**
     * @param iterable<View> $views
     */
    public static function assertEveryScreen(iterable $views, TranslatorBagInterface $translator): void
    {
        $problems = [];
        $screens = 0;
        foreach ($views as $view) {
            if (! HelpIntro::isHive($view->getName()) || \in_array($view->getType(), self::CONTAINERS, true)) {
                continue;
            }
            ++$screens;
            $problems = [...$problems, ...self::problemsOf($view, $translator)];
        }

        Assert::assertGreaterThan(0, $screens, 'No Hive screen was registered.');
        Assert::assertSame([], $problems);
    }

    /**
     * @return list<string>
     */
    private static function problemsOf(View $view, TranslatorBagInterface $translator): array
    {
        $name = $view->getName();
        $actions = $view->getOption('toolbarActions');
        $actions = \is_array($actions) ? array_values($actions) : [];
        $last = end($actions);
        $problems = [];
        if (! $last instanceof ToolbarAction || $last->getType() !== ToolbarOrder::HELP_ACTION) {
            $problems[] = $name . ': Help is not the last toolbar action';
        }
        if ($actions !== ToolbarOrder::sorted($actions)) {
            $problems[] = $name . ': the toolbar is out of order';
        }
        foreach (['en', 'nl'] as $locale) {
            if (! $translator->getCatalogue($locale)->has(HelpIntro::keyOf($name), 'admin')) {
                $problems[] = \sprintf('%s: no %s intro under %s', $name, $locale, HelpIntro::keyOf($name));
            }
        }

        return $problems;
    }
}
