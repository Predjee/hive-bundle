<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Infrastructure\Sulu;

use Doctrine\ORM\EntityManagerInterface;
use Sulu\Bundle\ActivityBundle\Application\Collector\DomainEventCollectorInterface;
use Sulu\Bundle\ContactBundle\Domain\Event\ContactModifiedEvent;
use Sulu\Bundle\ContactBundle\Entity\Address;
use Sulu\Bundle\ContactBundle\Entity\AddressType;
use Sulu\Bundle\ContactBundle\Entity\ContactAddress;
use Sulu\Bundle\ContactBundle\Entity\ContactInterface;
use Sulu\Bundle\ContactBundle\Entity\Phone;
use Sulu\Bundle\ContactBundle\Entity\PhoneType;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Crm\Application\People\PeopleInterface;
use Yiggle\Hive\Crm\Application\People\PersonDetails;
use Yiggle\Hive\Crm\Application\People\PersonDetailsInterface;
use Yiggle\Hive\Crm\Application\People\PersonName;

/**
 * The main address and phone number of Sulu's contact. An editor's other addresses and numbers stay as they are.
 *
 * @internal
 */
final readonly class SuluPersonDetails implements PersonDetailsInterface
{
    public function __construct(
        private EntityManagerInterface $em,
        #[Autowire(service: 'sulu_activity.domain_event_collector')]
        private DomainEventCollectorInterface $activity,
        private PeopleInterface $people,
    ) {
    }

    #[\Override]
    public function of(string $contactId): ?PersonDetails
    {
        $contact = $this->contact($contactId);
        if ($contact === null) {
            return null;
        }
        $address = $contact->getMainAddress();

        return new PersonDetails(
            new PersonName($contact->getFirstName(), $contact->getLastName()),
            (string) $contact->getMainPhone(),
            trim($address?->getStreet() . ' ' . $address?->getNumber() . ' ' . $address?->getAddition()),
            (string) $address?->getZip(),
            (string) $address?->getCity(),
            (string) $address?->getCountryCode(),
        );
    }

    #[\Override]
    public function change(string $contactId, PersonDetails $details): void
    {
        $contact = $this->contact($contactId);
        if ($contact === null) {
            return;
        }
        $contact->setFirstName($details->name->first);
        $contact->setLastName($details->name->last);
        $this->changePhone($contact, $details->phone);
        $this->changeAddress($contact, $details);
        $this->activity->collect(new ContactModifiedEvent($contact, []));
        $this->em->flush();
    }

    private function changePhone(ContactInterface $contact, string $number): void
    {
        $main = $contact->getMainPhone();
        $phone = array_find($contact->getPhones()->toArray(), static fn (Phone $phone): bool => $phone->getPhone() === $main);
        $contact->setMainPhone($number === '' ? null : $number);
        if ($number === '') {
            $phone === null || $contact->removePhone($phone);

            return;
        }
        if ($phone === null) {
            $phone = new Phone()->setPhoneType($this->first(PhoneType::class));
            $contact->addPhone($phone);
        }
        $phone->setPhone($number);
        $this->em->persist($phone);
    }

    private function changeAddress(ContactInterface $contact, PersonDetails $details): void
    {
        $address = $contact->getMainAddress();
        if ($address === null && ! $details->hasAddress()) {
            return;
        }
        if ($address === null) {
            $address = new Address()->setAddressType($this->first(AddressType::class));
            $link = new ContactAddress()->setMain(true)->setAddress($address)->setContact($contact);
            $contact->addContactAddress($link);
            $address->addContactAddress($link);
            $this->em->persist($link);
        }
        $address->setStreet($details->street)->setNumber(null)->setAddition(null)->setZip($details->postalCode)->setCity($details->city)->setCountryCode($details->country === '' ? null : $details->country);
        $this->em->persist($address);
    }

    /**
     * Contacts kept elsewhere have numbers too, and those are somebody else's here.
     */
    private function contact(string $id): ?ContactInterface
    {
        return $this->people instanceof SuluPeople && ctype_digit($id) ? $this->em->find(ContactInterface::class, (int) $id) : null;
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $kind
     *
     * @return T
     */
    private function first(string $kind): object
    {
        return $this->em->getRepository($kind)->findOneBy([], [
            'id' => 'ASC',
        ]) ?? throw new \LogicException('Sulu has no kinds of addresses and phone numbers: run bin/adminconsole sulu:build.');
    }
}
