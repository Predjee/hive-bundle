<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\Application\Admin\Message;

/**
 * @internal
 */
final readonly class ModifyReturnSettingsMessage
{
    /**
     * @param array<string, mixed> $values as the form sent them
     * @param string               $locale of the texts in it
     */
    public function __construct(
        public array $values,
        public string $locale,
    ) {
    }
}
