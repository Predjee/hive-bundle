<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Kind;

/**
 * A kind that is no form to an editor, such as the checkout: a screen of its own in the menu, without the rest of a form. A
 * site with one of them opens it at once.
 *
 * @api
 */
interface FormKindWithScreenInterface extends FormKindInterface
{
    /**
     * @return non-empty-list<string> tabs of a form in this order, such as `steps`, `payment`, `email` and `details`; those of a module that
     *                                is off are left out
     */
    public function screenTabs(): array;
}
