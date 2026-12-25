<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\People;

/**
 * Where contacts are kept. By default that is Sulu's own *Contacts*; alias it to a class of your own to keep them in another
 * CRM. The bundle holds only which contact sent what.
 *
 * @api
 */
interface PeopleInterface
{
    /**
     * Null when there is no such contact, or not any more.
     */
    public function find(string $id): ?Person;

    /**
     * The contact with this address, in upper or lower case; the oldest when there are more.
     */
    public function ofEmail(string $email): ?Person;

    public function add(NewPerson $person): Person;
}
