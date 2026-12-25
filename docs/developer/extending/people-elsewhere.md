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

## Organisations

`Crm\Application\Organisations\OrganisationsInterface` puts somebody in the organisation whose tax or registration number they gave. Alias it
too, or with people elsewhere Sulu's organisations stay empty: they only hold Sulu's own contacts.

## Mailings

`Crm\Application\Consent\MailConsentsInterface` answers whether an address may be mailed, gives the page where somebody withdraws it, and
withdraws it for you. Two events keep a mailing tool up to date:

```php
// src/Crm/KeepMailingList.php
<?php

declare(strict_types=1);

namespace App\Crm;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Yiggle\Hive\Crm\Application\Consent\MailConsentsInterface;
use Yiggle\Hive\Crm\Domain\Event\MailConsentGivenEvent;
use Yiggle\Hive\Crm\Domain\Event\MailConsentWithdrawnEvent;

final readonly class KeepMailingList
{
    public function __construct(
        private MailingClient $mailings,
        private MailConsentsInterface $consents,
    ) {
    }

    #[AsEventListener]
    public function add(MailConsentGivenEvent $event): void
    {
        $this->mailings->subscribe($event->email, $this->consents->withdrawUrl($event->email));
    }

    #[AsEventListener]
    public function remove(MailConsentWithdrawnEvent $event): void
    {
        $this->mailings->unsubscribe($event->email);
    }
}
```

- Put the withdraw page in the foot of every mailing, and in its `List-Unsubscribe` header with `List-Unsubscribe-Post:
  List-Unsubscribe=One-Click`: a POST to it withdraws at once.
- When somebody unsubscribes in the tool itself, call `withdraw()` from its webhook, so both agree.
- The event of a yes is dispatched on the queue, that of a withdrawal in the request: keep it short or dispatch a message.
