<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Organisations;

use Yiggle\Hive\Crm\Application\People\Person;

/**
 * The organisations people are of. Alias it to keep them in another CRM, together with
 * Yiggle\Hive\Crm\Application\People\PeopleInterface.
 *
 * @api
 */
interface OrganisationsInterface
{
    /**
     * Finds the organisation by one of its numbers, or adds it, and puts the person in it. Does nothing when they are in it already.
     * One that is there keeps its name. Runs on the queue, so it may be slow and may throw to be tried again.
     */
    public function join(Person $person, NewOrganisation $organisation): void;
}
