<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Locale;

use Yiggle\Hive\Form\Domain\Model\FormInterface;

/**
 * The language of a form, for what is made outside the request of its visitor: a worker or an editor has another.
 *
 * @api
 *
 * @use-only
 */
interface FormLocaleInterface
{
    public function of(?FormInterface $form): string;

    /**
     * Translates everything the callback does in the language of the form.
     *
     * @template T
     *
     * @param callable(): T $callback
     * @return T
     */
    public function run(FormInterface $form, callable $callback): mixed;
}
