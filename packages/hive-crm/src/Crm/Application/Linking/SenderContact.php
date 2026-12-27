<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Linking;

use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Lock\LockFactory;
use Yiggle\Hive\Crm\Application\People\NewPerson;
use Yiggle\Hive\Crm\Application\People\PeopleInterface;
use Yiggle\Hive\Crm\Application\People\Person;
use Yiggle\Hive\Crm\Domain\Repository\ContactTracesInterface;

/**
 * Finds or makes the contact of somebody who sent something. One that is there keeps the name it has, as editors may have corrected it.
 *
 * @internal
 */
final readonly class SenderContact
{
    private const string LOCK = 'yiggle_hive.contact.';

    public function __construct(
        private PeopleInterface $people,
        private ContactTracesInterface $traces,
        #[Autowire(service: 'lock.factory')]
        private LockFactory $locks,
        private ClockInterface $clock,
    ) {
    }

    /**
     * Two submissions of one new person at the same moment make one contact.
     */
    public function of(NewPerson $sender): Person
    {
        $lock = $this->locks->createLock(self::LOCK . hash('xxh128', mb_strtolower($sender->email)));
        $lock->acquire(true);
        try {
            return $this->people->ofEmail($sender->email) ?? $this->make($sender);
        } finally {
            $lock->release();
        }
    }

    private function make(NewPerson $sender): Person
    {
        $person = $this->people->add($sender);
        $this->traces->rememberMade($person->id, $this->clock->now());

        return $person;
    }
}
