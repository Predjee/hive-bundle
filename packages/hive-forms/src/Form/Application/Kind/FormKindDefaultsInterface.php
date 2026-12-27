<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Kind;

/**
 * What a kind may decide on top of its field types and steps: how a new form starts and the words around finishing it.
 *
 * @api
 */
interface FormKindDefaultsInterface extends FormKindInterface
{
    /**
     * The first email field among them gets the confirmation mail, with what was ordered and a copy of the answers. The
     * thank-you screen shows the same.
     *
     * @return list<StarterField> in order
     */
    public function starterFields(): array;

    /**
     * The button that sends the form while the editor chose no text: a translation key (domain `yiggle_hive`).
     */
    public function submitLabel(): string;

    /**
     * The button that lets a visitor start over while a payment is open: a translation key (domain `yiggle_hive`). A
     * form that is sent offers none.
     */
    public function startOverLabel(): string;

    /**
     * The text on the thank-you screen while the editor wrote none: a translation key (domain `yiggle_hive`).
     */
    public function successText(): string;
}
