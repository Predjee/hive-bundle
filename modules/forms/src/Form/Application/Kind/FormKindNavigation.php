<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Kind;

/**
 * `label` is a translation key (domain `admin`), `icon` a Sulu icon such as `su-storage`, and `position` its place among
 * Sulu's top-level items. Without `inMenu` the kind has its list, and your own Sulu admin puts the item where it fits.
 * `emptyTitle` and `emptyText` are translation keys too: what the list says while there is none, and why to add one.
 *
 * @api
 */
final readonly class FormKindNavigation
{
    public function __construct(
        public string $label,
        public string $icon = 'su-list-check',
        public int $position = 36,
        public bool $inMenu = true,
        public ?string $emptyTitle = null,
        public ?string $emptyText = null,
    ) {
    }
}
