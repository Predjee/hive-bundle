<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Infrastructure\Sulu;

use Doctrine\ORM\EntityManagerInterface;
use Sulu\Bundle\ActivityBundle\Application\Collector\DomainEventCollectorInterface;
use Sulu\Bundle\ContactBundle\Domain\Event\AccountCreatedEvent;
use Sulu\Bundle\ContactBundle\Entity\AccountContact;
use Sulu\Bundle\ContactBundle\Entity\AccountInterface;
use Sulu\Bundle\ContactBundle\Entity\AccountRepositoryInterface;
use Sulu\Bundle\ContactBundle\Entity\ContactInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Crm\Application\Organisations\NewOrganisation;
use Yiggle\Hive\Crm\Application\Organisations\OrganisationsInterface;
use Yiggle\Hive\Crm\Application\People\Person;

/**
 * Sulu's own organisations, under *Contacts > Organizations*.
 *
 * @internal
 */
final readonly class SuluOrganisations implements OrganisationsInterface
{
    public function __construct(
        private EntityManagerInterface $em,
        #[Autowire(service: 'sulu.repository.account')]
        private AccountRepositoryInterface $accounts,
        #[Autowire(service: 'sulu_activity.domain_event_collector')]
        private DomainEventCollectorInterface $events,
    ) {
    }

    #[\Override]
    public function join(Person $person, NewOrganisation $organisation): void
    {
        $contact = ctype_digit($person->id) ? $this->em->find(ContactInterface::class, (int) $person->id) : null;
        if ($contact === null) {
            return;
        }
        $account = $this->known($organisation) ?? $this->add($organisation);
        $memberships = $contact->getAccountContacts();
        if ($memberships->exists(static fn (int $key, AccountContact $membership): bool => $membership->getAccount() === $account)) {
            return;
        }
        $membership = new AccountContact();
        $membership->setContact($contact);
        $membership->setAccount($account);
        // Sulu shows the main one on the contact; an editor's choice stays.
        $membership->setMain($memberships->isEmpty());
        $contact->addAccountContact($membership);
        $account->addAccountContact($membership);
        $this->em->persist($membership);
        $this->em->flush();
    }

    private function known(NewOrganisation $organisation): ?AccountInterface
    {
        /** @var list<AccountInterface> $found */
        $found = $this->em->createQueryBuilder()
            ->select('account')
            ->from($this->accounts->getClassName(), 'account')
            ->andWhere('account.uid = :taxId OR account.registerNumber = :registration')
            ->setParameter('taxId', $organisation->taxId)
            ->setParameter('registration', $organisation->registrationNumber)
            ->orderBy('account.id', 'ASC')
            ->setMaxResults(1)
            ->getQuery()
            ->getResult();

        return $found[0] ?? null;
    }

    private function add(NewOrganisation $organisation): AccountInterface
    {
        /** @var AccountInterface $account */
        $account = $this->accounts->createNew();
        $account->setName($organisation->name);
        $account->setUid($organisation->taxId);
        $account->setRegisterNumber($organisation->registrationNumber);
        $this->em->persist($account);
        $this->events->collect(new AccountCreatedEvent($account, []));

        return $account;
    }
}
