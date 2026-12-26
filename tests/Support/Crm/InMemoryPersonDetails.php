<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Crm;

use Yiggle\Hive\Crm\Application\People\PersonDetails;
use Yiggle\Hive\Crm\Application\People\PersonDetailsInterface;
use Yiggle\Hive\Crm\Application\People\PersonName;

/**
 * Beside `InMemoryPeople`.
 */
final class InMemoryPersonDetails implements PersonDetailsInterface
{
    /**
     * @var array<string, PersonDetails> by id
     */
    private array $details = [];

    public function __construct(
        private readonly InMemoryPeople $people,
    ) {
    }

    #[\Override]
    public function of(string $contactId): ?PersonDetails
    {
        $person = $this->people->people[$contactId] ?? null;

        return $person === null ? null : $this->details[$contactId] ?? new PersonDetails(new PersonName($person->firstName, $person->lastName));
    }

    #[\Override]
    public function change(string $contactId, PersonDetails $details): void
    {
        $this->details[$contactId] = $details;
    }
}
