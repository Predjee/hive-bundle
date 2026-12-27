<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Model;

/**
 * One locale's text of a catalogue entity, a row of its `*_translations` table.
 *
 * @internal
 */
interface LabelRow
{
    public function getLocale(): string;

    public function getLabel(): string;

    public function rewrite(string $label): void;
}
