<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Sulu\Admin;

use Sulu\Bundle\AdminBundle\Admin\View\ToolbarAction;

/**
 * Every Hive screen orders its toolbar the same way: save and add, preview, the record's own actions, delete, help.
 *
 * @internal
 */
final class ToolbarOrder
{
    private const array FIRST = [
        'sulu_admin.save' => 0,
        'sulu_admin.add' => 1,
    ];

    private const int PREVIEW = 2;

    private const int OWN = 3;

    private const int DELETE = 4;

    private const int HELP = 5;

    public const string HELP_ACTION = 'yiggle_hive.help';

    private function __construct()
    {
    }

    /**
     * Stable: actions of the same kind keep the order their admin gave them.
     *
     * @param list<mixed> $actions
     *
     * @return list<mixed>
     */
    public static function sorted(array $actions): array
    {
        $ranked = [];
        foreach (array_values($actions) as $position => $action) {
            $ranked[] = [self::rank($action), $position, $action];
        }
        usort($ranked, static fn (array $a, array $b): int => [$a[0], $a[1]] <=> [$b[0], $b[1]]);

        return array_column($ranked, 2);
    }

    private static function rank(mixed $action): int
    {
        $type = $action instanceof ToolbarAction ? (string) $action->getType() : '';

        return match (true) {
            isset(self::FIRST[$type]) => self::FIRST[$type],
            $type === self::HELP_ACTION => self::HELP,
            $type === 'sulu_admin.delete' => self::DELETE,
            str_contains($type, 'preview') => self::PREVIEW,
            default => self::OWN,
        };
    }
}
