<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Kind;

/**
 * A kind whose submissions go by another name and are worked on in another screen, such as orders. Without it they carry the title of the form, which only
 * editors know when every customer uses the same one, and are found in the inbox of the form.
 *
 * @api
 */
interface FormKindWithOwnSubmissionsInterface extends FormKindInterface
{
    /**
     * Translation key (domain `yiggle_hive`) with `%reference%`, as in the middle of a sentence to the customer.
     */
    public function submissionName(): string;

    /**
     * Path in the admin, such as `/shop/orders?order=%submission%`; its uuid replaces `%submission%`.
     */
    public function submissionPath(): string;
}
