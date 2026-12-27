<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Kind;

/**
 * The words of the mails about a form of this kind while the editor wrote none. They are translation keys (domain `yiggle_hive`), and the texts may
 * hold mail variables such as `{{reference}}`. Without it a mail carries the title of the form, which says little about an order.
 *
 * @api
 */
interface FormKindMailsInterface extends FormKindInterface
{
    public function customerMailSubject(): string;

    /**
     * Null for a mail that says enough without.
     */
    public function customerMailText(): ?string;

    /**
     * The subject of the mail to the organisation.
     */
    public function organisationMailSubject(): string;

    /**
     * The mails about a later step that a new form of the kind sends without anybody switching them on. A name nobody registered does nothing.
     *
     * @return list<string> keys of `LifecycleMailTypeInterface`, such as `payment_refunded`
     */
    public function mailsFromTheStart(): array;
}
