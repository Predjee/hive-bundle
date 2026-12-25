<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Model;

/**
 * How visitors filter a number: two boxes, or a slider between the lowest and highest value found over those boxes.
 *
 * @api
 */
enum FilterDisplay: string
{
    case Boxes = 'boxes';
    case Slider = 'slider';

    public function labelKey(): string
    {
        return 'yiggle_hive.catalog.filter_display.' . $this->value;
    }
}
