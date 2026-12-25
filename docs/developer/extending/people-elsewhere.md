# Contacts in another CRM

> **Who is this for:** developers of a site whose contacts are kept in another CRM than Sulu.
> **What you will know:** the class that takes, and what the bundle asks of it.

With `crm.enabled` on, the bundle finds or makes a contact for everybody who completes a form
([ADR 066](../../adr/066-the-crm-uses-sulus-contacts.md)). By default that is a contact of Sulu.

```php
// src/Crm/HubSpotPeople.php
<?php

declare(strict_types=1);

namespace App\Crm;

use Yiggle\Hive\Crm\Application\People\NewPerson;
use Yiggle\Hive\Crm\Application\People\PeopleInterface;
use Yiggle\Hive\Crm\Application\People\Person;

final readonly class HubSpotPeople implements PeopleInterface
{
    public function __construct(
        private HubSpotClient $crm,
    ) {
    }

    public function find(string $id): ?Person
    {
        return $this->person($this->crm->contact($id));
    }

    public function ofEmail(string $email): ?Person
    {
        return $this->person($this->crm->contactWithEmail($email));
    }

    public function search(string $term, int $limit): array
    {
        return array_map(static fn (HubSpotContact $contact): Person => new Person($contact->id, $contact->name, $contact->url, $contact->email), $this->crm->search($term, $limit));
    }

    public function add(NewPerson $person): Person
    {
        $contact = $this->crm->create($person->email, $person->firstName, $person->lastName);

        return new Person($contact->id, $contact->name, $contact->url, $contact->email);
    }

    private function person(?HubSpotContact $contact): ?Person
    {
        return $contact === null ? null : new Person($contact->id, $contact->name, $contact->url, $contact->email);
    }
}
```

```yaml
# config/services.yaml
services:
    Yiggle\Hive\Crm\Application\People\PeopleInterface:
        alias: App\Crm\HubSpotPeople
```

- `ofEmail()` and `add()` run on the queue. When they throw, Messenger tries again, so a CRM that is away holds up nobody.
- `find()` runs when an editor opens a submission: remember its answer, and give the client a short timeout. When it throws, the
  submission shows without the contact and the log says why.
- `search()` runs while an editor types a name or address, to choose whose submission it is.
- The bundle stores the id only. *Activity* on the contact is a tab of Sulu, so with another CRM editors see who sent something and open it there.
- To send the CRM more than who somebody is, use [webhooks](../../user/integrations.md) or a listener ([Events](events.md)).
