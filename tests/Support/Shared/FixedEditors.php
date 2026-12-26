<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Shared;

use Yiggle\Hive\Shared\Application\Admin\Security\EditorsInterface;

final class FixedEditors implements EditorsInterface
{
    public const int EDITOR = 7;

    public const string EDITOR_NAME = 'Erin Editor';

    #[\Override]
    public function current(): int
    {
        return self::EDITOR;
    }

    #[\Override]
    public function namesOf(array $userIds): array
    {
        return \in_array(self::EDITOR, $userIds, true) ? [
            self::EDITOR => self::EDITOR_NAME,
        ] : [];
    }
}
