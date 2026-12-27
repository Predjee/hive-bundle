<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Infrastructure\Sulu;

use Doctrine\ORM\EntityManagerInterface;
use Sulu\Bundle\ContactBundle\Contact\ContactManager;
use Sulu\Bundle\ContactBundle\Entity\ContactInterface;
use Sulu\Bundle\ContactBundle\Entity\ContactRepositoryInterface;
use Sulu\Bundle\ContactBundle\Entity\EmailType;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Crm\Application\Admin\CrmAdminKeys;
use Yiggle\Hive\Crm\Application\People\NewPerson;
use Yiggle\Hive\Crm\Application\People\PeopleInterface;
use Yiggle\Hive\Crm\Application\People\Person;
use Yiggle\Hive\Shared\Domain\Joined;

/**
 * Sulu's own contacts, so there is one list of people, with Sulu's form, permissions, trash and activity log.
 *
 * @internal
 */
final readonly class SuluPeople implements PeopleInterface
{
    public function __construct(
        private EntityManagerInterface $em,
        #[Autowire(service: 'sulu.repository.contact')]
        private ContactRepositoryInterface $contacts,
        #[Autowire(service: 'sulu_contact.contact_manager')]
        private ContactManager $manager,
        private ErasedContact $erased,
    ) {
    }

    #[\Override]
    public function find(string $id): ?Person
    {
        $contact = ctype_digit($id) ? $this->em->find(ContactInterface::class, (int) $id) : null;

        return $contact === null ? null : self::person($contact);
    }

    #[\Override]
    public function ofEmail(string $email): ?Person
    {
        /** @var list<ContactInterface> $found */
        $found = $this->em->createQueryBuilder()
            ->select('contact')
            ->from($this->contacts->getClassName(), 'contact')
            ->leftJoin('contact.emails', 'address')
            ->andWhere('LOWER(address.email) = :email OR LOWER(contact.mainEmail) = :email')
            ->setParameter('email', mb_strtolower($email))
            ->orderBy('contact.id', 'ASC')
            ->setMaxResults(1)
            ->getQuery()
            ->getResult();

        return $found === [] ? null : self::person($found[0]);
    }

    #[\Override]
    public function search(string $term, int $limit): array
    {
        $query = $this->em->createQueryBuilder()
            ->select('DISTINCT contact')
            ->from($this->contacts->getClassName(), 'contact')
            ->leftJoin('contact.emails', 'address')
            ->orderBy('contact.lastName', 'ASC')
            ->addOrderBy('contact.id', 'ASC')
            ->setMaxResults($limit);
        // The words in the order they were typed: `jan bak` finds Jan de Bakker.
        $words = Joined::with('%', explode(' ', addcslashes(mb_strtolower($term), '%_\\')));
        $query->andWhere("LOWER(CONCAT(contact.firstName, ' ', contact.lastName)) LIKE :words OR LOWER(contact.mainEmail) LIKE :words OR LOWER(address.email) LIKE :words")
            ->setParameter('words', '%' . $words . '%');
        /** @var list<ContactInterface> $found */
        $found = $query->getQuery()->getResult();

        return array_map(self::person(...), $found);
    }

    /**
     * Through Sulu's manager, so it is in the activity log and the search like one an editor adds.
     */
    #[\Override]
    public function add(NewPerson $person): Person
    {
        $type = $this->em->getRepository(EmailType::class)->findOneBy([], [
            'id' => 'ASC',
        ]) ?? throw new \LogicException('Sulu has no email types: run bin/adminconsole sulu:build.');
        $contact = $this->manager->save([
            // Sulu wants both names; the address stands in for one that was not asked.
            'firstName' => $person->firstName,
            'lastName' => $person->firstName === '' && $person->lastName === '' ? $person->email : $person->lastName,
            'contactDetails' => [
                'emails' => [[
                    'email' => $person->email,
                    'emailType' => $type->getId(),
                ]],
            ],
        ]);

        return self::person($contact);
    }

    #[\Override]
    public function remove(string $id): bool
    {
        if ($this->find($id) === null) {
            return true;
        }
        if ($this->erased->isKept((int) $id)) {
            return false;
        }
        ($this->manager->delete())((int) $id);
        $this->erased->clean((int) $id);

        return true;
    }

    private static function person(ContactInterface $contact): Person
    {
        $name = trim($contact->getFirstName() . ' ' . $contact->getLastName());

        return new Person((string) $contact->getId(), $name === '' ? (string) $contact->getMainEmail() : $name, '#/contacts/' . $contact->getId() . CrmAdminKeys::ACTIVITY_PATH, $contact->getMainEmail());
    }
}
