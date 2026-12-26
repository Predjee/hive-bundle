<?php

declare(strict_types=1);

namespace Yiggle\Hive\Slice;

use Symfony\Component\DependencyInjection\Compiler\PassConfig;
use Yiggle\Hive\Form\Application\Kind\AsFormKind;
use Yiggle\Hive\Form\Application\OptionSource\AsOptionSource;
use Yiggle\Hive\Form\Domain\FieldType\AsFieldType;
use Yiggle\Hive\Form\Infrastructure\Symfony\DependencyInjection\Compiler\SettingsSectionKeysPass;
use Yiggle\Hive\Submission\UserInterface\FieldType\WebsitePartPass;

/**
 * Forms, what visitors send with them, and the mails and webhooks about it.
 *
 * @internal
 */
final class FormsSlice extends Slice
{
    #[\Override]
    public static function key(): string
    {
        return 'forms';
    }

    #[\Override]
    public function contexts(): array
    {
        return ['form', 'submission', 'notification', 'upload'];
    }

    #[\Override]
    public function compilerPasses(): iterable
    {
        yield [new WebsitePartPass()];
        // After decoration, so a decorator that replaces a section is the one checked.
        yield [new SettingsSectionKeysPass(), PassConfig::TYPE_BEFORE_REMOVING];
    }

    #[\Override]
    public function uniqueKeys(): array
    {
        return [
            AsFieldType::TAG => 'key',
            AsFormKind::TAG => 'key',
            AsOptionSource::TAG => 'key',
        ];
    }
}
