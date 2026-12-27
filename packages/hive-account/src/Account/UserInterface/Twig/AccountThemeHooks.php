<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\UserInterface\Twig;

use Yiggle\Hive\Shared\Application\Theme\ThemeHooksInterface;

/**
 * The element keys of the account.
 *
 * @internal
 */
final readonly class AccountThemeHooks implements ThemeHooksInterface
{
    /**
     * Part of the documented markup contract.
     */
    private const array HOOKS = [
        'account' => 'hive-account',
        'account_head' => 'hive-account__head',
        'account_section' => 'hive-account__section',
        'account_section_title' => 'hive-account__section-title',
        'account_rows' => 'hive-account__rows',
        'account_row' => 'hive-account__row',
        'account_row_main' => 'hive-account__row-main',
        'account_row_title' => 'hive-account__row-title',
        'account_row_detail' => 'hive-account__row-detail',
        'account_row_side' => 'hive-account__row-side',
        'account_state' => 'hive-account__state',
        'account_actions' => 'hive-account__actions',
        'account_empty' => 'hive-account__empty',
        'account_menu' => 'hive-account__menu',
        'account_menu_link' => 'hive-account__menu-link',
        'account_lines' => 'hive-account__lines',
        'account_line' => 'hive-account__line',
        'account_form' => 'hive-account__form',
        'account_addresses' => 'hive-account__addresses',
        'account_part' => 'hive-account-part',
        'account_link' => 'hive-account-link',
    ];

    #[\Override]
    public function hooks(): array
    {
        return self::HOOKS;
    }
}
