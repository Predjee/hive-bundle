<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Crm;

use Yiggle\Hive\Crm\Application\People\NewPerson;
use Yiggle\Hive\Crm\Application\People\PeopleInterface;
use Yiggle\Hive\Crm\Application\People\Person;

/**
 * Contacts kept somewhere else than in Sulu, on public types only.
 */
final class InMemoryPeople implements PeopleInterface
{
    /**
     * @var array<string, NewPerson> by id
     */
    public array $people = [];

    public bool $down = false;

    #[\Override]
    public function find(string $id): ?Person
    {
        if ($this->down) {
            throw new \RuntimeException('No answer.');
        }

        return isset($this->people[$id]) ? new Person($id, $this->people[$id]->name(), '#/contacts/' . $id . '/activity', $this->people[$id]->email) : null;
    }

    #[\Override]
    public function ofEmail(string $email): ?Person
    {
        $id = array_find_key($this->people, static fn (NewPerson $person): bool => mb_strtolower($person->email) === mb_strtolower($email));

        return $id === null ? null : $this->find((string) $id);
    }

    #[\Override]
    public function search(string $term, int $limit): array
    {
        $found = array_filter($this->people, static fn (NewPerson $person): bool => str_contains(mb_strtolower($person->name() . ' ' . $person->email), mb_strtolower($term)));

        return \array_slice(array_values(array_filter(array_map(fn (string $id): ?Person => $this->find($id), array_map(strval(...), array_keys($found))))), 0, $limit);
    }

    #[\Override]
    public function remove(string $id): bool
    {
        unset($this->people[$id]);

        return true;
    }

    #[\Override]
    public function add(NewPerson $person): Person
    {
        $id = 'c' . (\count($this->people) + 1);
        $this->people[$id] = $person;

        return new Person($id, $person->name(), '#/contacts/' . $id . '/activity', $person->email);
    }
}
