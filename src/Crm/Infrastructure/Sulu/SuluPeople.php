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

    private static function person(ContactInterface $contact): Person
    {
        $name = trim($contact->getFirstName() . ' ' . $contact->getLastName());

        return new Person((string) $contact->getId(), $name === '' ? (string) $contact->getMainEmail() : $name, '#/contacts/' . $contact->getId() . CrmAdminKeys::ACTIVITY_PATH);
    }
}
