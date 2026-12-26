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

    public function remove(string $id): bool
    {
        $this->crm->delete($id);

        return true;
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
- `remove()` runs when somebody asked to be forgotten, and from `yiggle:hive:forget-contacts`. Return `false` for who has to stay.
- `search()` runs while an editor types a name or address, to choose whose submission it is.
- The bundle stores the id only. *Activity* on the contact is a tab of Sulu, so with another CRM editors see who sent something and open it there.
- To send the CRM more than who somebody is, use [webhooks](../../user/integrations.md) or a listener ([Events](events.md)).

## Name, phone number and address

`Crm\Application\People\PersonDetailsInterface` reads and changes the `PersonDetails` of a contact: a `PersonName`, a phone number and an address. The
[customer account](account.md) uses it to let customers change them, and the checkout to fill them in. Alias it too: Sulu's own answers for
Sulu's contacts only, so without it customers see no form.

## Labels

`Crm\Application\People\LabelledPeopleInterface` says who has a label, for groups of contacts. By default labels are the tags of Sulu's contacts.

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

## Conditions of your own in a group

Implement `Crm\Application\Groups\GroupConditionInterface` to let a group ask something only your site knows. It becomes a section of the
group's form:

```php
// src/Crm/LivesIn.php
<?php

declare(strict_types=1);

namespace App\Crm;

use App\Repository\MemberRepository;
use Yiggle\Hive\Crm\Application\Groups\GroupConditionInterface;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsSectionBuilder;

final readonly class LivesIn implements GroupConditionInterface
{
    public function __construct(
        private MemberRepository $members,
    ) {
    }

    public static function key(): string
    {
        return 'app.lives_in';
    }

    public static function payloadKeys(): array
    {
        return ['appRegion'];
    }

    public function position(): int
    {
        return 250;
    }

    public function isAvailable(): bool
    {
        return true;
    }

    public function build(SettingsSectionBuilder $section): void
    {
        $section->title('app.group.lives_in');
        $section->text('appRegion', 'app.group.region');
    }

    public function contactsThatMeet(array $values, ?array $among): ?array
    {
        $region = $values['appRegion'] ?? '';

        return $region === '' ? null : $this->members->contactIdsIn($region, $among);
    }
}
```

Return `null` when the editor filled in nothing: then it does not matter. `$among` names the only contacts that count, so asking about one
person stays quick.
