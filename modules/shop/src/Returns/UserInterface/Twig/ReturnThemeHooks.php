<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\UserInterface\Twig;

use Yiggle\Hive\Shared\Application\Theme\ThemeHooksInterface;

/**
 * @internal
 */
final readonly class ReturnThemeHooks implements ThemeHooksInterface
{
    #[\Override]
    public function hooks(): array
    {
        return [
            'return_link' => 'hive-return-link',
            'return_form' => 'hive-return-form',
            'return_lines' => 'hive-return-form__lines',
            'return_line' => 'hive-return-form__line',
            'return_units' => 'hive-return-form__units',
            'return' => 'hive-return',
            'return_title' => 'hive-return__title',
            'return_steps' => 'hive-return__steps',
            'return_address' => 'hive-return__address',
        ];
    }
}
