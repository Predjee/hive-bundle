<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\People;

/**
 * The name, phone number and address kept with a contact, which customers change in their account. By default those of Sulu's contact;
 * alias it, as you do with `PeopleInterface`, to keep them elsewhere.
 *
 * @api
 */
interface PersonDetailsInterface
{
    /**
     * Null when nothing can be kept for this contact.
     */
    public function of(string $contactId): ?PersonDetails;

    /**
     * Does nothing for a contact that is gone.
     */
    public function change(string $contactId, PersonDetails $details): void;
}
