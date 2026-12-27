<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Kind;

/**
 * A field a new form of a kind starts with; the editor changes or removes it like any other.
 *
 * @api
 */
final readonly class StarterField
{
    /**
     * @param string               $step      the key of the required step it sits in
     * @param string               $label     text or translation key (domain `yiggle_hive`)
     * @param array<string, mixed> $config    the settings of its type, such as its `role`
     */
    public function __construct(
        public string $step,
        public string $name,
        public string $type,
        public string $label,
        public StarterPlacement $placement = new StarterPlacement(),
        public array $config = [],
    ) {
    }
}
