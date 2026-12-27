<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Cart;

use Yiggle\Hive\Shop\Domain\Model\CartLine;
use Yiggle\Hive\Shop\Domain\TextQuestion;

/**
 * What the visitor changed in the texts of the cart: the text of each unit, or for many units how many get each text.
 *
 * @internal
 */
final readonly class ChangedTexts
{
    /**
     * @param array<string, list<string>> $written by item id, one for each unit
     * @param array<string, list<int>>    $counted by item id, one for each text the line has
     */
    public function __construct(
        private array $written = [],
        private array $counted = [],
    ) {
    }

    public function writeOn(CartLine $line, ?TextQuestion $question): void
    {
        $item = $line->getItemId();
        if (isset($this->counted[$item])) {
            $line->count($this->counted[$item]);
        }
        if (isset($this->written[$item]) && $question !== null) {
            $line->write($question->written($this->written[$item]));
        }
    }
}
