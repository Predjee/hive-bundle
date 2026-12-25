<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Crm;

use Yiggle\Hive\Crm\Application\Organisations\NewOrganisation;
use Yiggle\Hive\Crm\Application\Organisations\OrganisationsInterface;
use Yiggle\Hive\Crm\Application\People\Person;

final class InMemoryOrganisations implements OrganisationsInterface
{
    /**
     * @var list<array{string, NewOrganisation}>
     */
    public array $joined = [];

    #[\Override]
    public function join(Person $person, NewOrganisation $organisation): void
    {
        $this->joined[] = [$person->id, $organisation];
    }
}
