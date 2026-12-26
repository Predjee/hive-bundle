<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\OptionSource;

/**
 * Lists of which the site knows by itself what applies to the visitor, such as what is in their cart or which group of
 * customers they are in. Registered with {@see AsOptionSource}; an editor picks a list for the field *What we already
 * know* and uses it in the rules of other questions. The visitor is never asked and never shown it.
 *
 * @api
 */
interface KnownChoicesInterface extends OptionListsInterface
{
    /**
     * Asked again on every step, and only while the page is for one visitor.
     *
     * @return list<string> the values of the options that apply; others are ignored
     */
    public function known(string $list, OptionRequest $request): array;
}
