<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\Set\ValueObject\LevelSetList;
use Rector\Set\ValueObject\SetList;

return static function (RectorConfig $rectorConfig): void {
    $rectorConfig->paths([
        __DIR__ . '/modules',
        __DIR__ . '/mate',
        __DIR__ . '/packages',
        __DIR__ . '/tests',
    ]);

    $rectorConfig->sets([
        LevelSetList::UP_TO_PHP_84,
        // DIT ZIJN DE BELANGRIJKSTE VOOR PHPSTAN LEVEL 7:
        SetList::TYPE_DECLARATION,
        SetList::DEAD_CODE,
    ]);

    $rectorConfig->skip([
        // Keep defensive casts on values coming from JSON config / database.
        \Rector\DeadCode\Rector\Cast\RecastingRemovalRector::class,
        // A controller fixture whose empty method only carries the attribute under test.
        \Rector\DeadCode\Rector\ClassMethod\RemoveEmptyClassMethodRector::class => [
            __DIR__ . '/tests/Unit/Shared/Infrastructure/Sulu/Admin/RequiresPermissionListenerTest.php',
        ],
        __DIR__ . '/vendor',
        __DIR__ . '/var',
    ]);
};
