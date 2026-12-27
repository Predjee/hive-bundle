<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Organisations;

use Yiggle\Hive\Crm\Application\People\Person;

/**
 * For a site without Sulu that keeps people only.
 *
 * @internal
 */
final readonly class NoOrganisations implements OrganisationsInterface
{
    #[\Override]
    public function join(Person $person, NewOrganisation $organisation): void
    {
    }
}
