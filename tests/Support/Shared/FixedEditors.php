<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Shared;

use Yiggle\Hive\Shared\Application\Admin\Security\EditorsInterface;

final class FixedEditors implements EditorsInterface
{
    public const int EDITOR = 7;

    public const string EDITOR_NAME = 'Erin Editor';

    public const int COLLEAGUE = 8;

    #[\Override]
    public function current(): int
    {
        return self::EDITOR;
    }

    #[\Override]
    public function all(): array
    {
        return [
            self::COLLEAGUE => 'Carl Colleague',
            self::EDITOR => self::EDITOR_NAME,
        ];
    }

    #[\Override]
    public function namesOf(array $userIds): array
    {
        return array_intersect_key($this->all(), array_flip($userIds));
    }
}
