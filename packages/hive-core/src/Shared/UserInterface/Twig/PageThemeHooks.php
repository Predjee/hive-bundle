<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\UserInterface\Twig;

use Yiggle\Hive\Shared\Application\Theme\ThemeHooksInterface;

/**
 * The element keys every page of the bundle shares, whichever slice it is of.
 *
 * @internal
 */
final readonly class PageThemeHooks implements ThemeHooksInterface
{
    /**
     * Part of the documented markup contract.
     */
    private const array HOOKS = [
        'shell' => 'hive-shell',
        'label' => 'hive-label',
        'input' => 'hive-input',
        'select' => 'hive-input hive-select',
        'errors' => 'hive-errors',
        'error' => 'hive-error',
        'button_primary' => 'hive-btn hive-btn-primary',
        'button_secondary' => 'hive-btn hive-btn-secondary',
        'button_link' => 'hive-btn-link-muted',
        'page' => 'hive-page',
        'page_card' => 'hive-page-card',
        'page_title' => 'hive-page-title',
        'instead' => 'hive-instead',
        'alert_error' => 'hive-alert hive-alert-error',
    ];

    #[\Override]
    public function hooks(): array
    {
        return self::HOOKS;
    }
}
