<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Consent;

use Psr\Clock\ClockInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Crm\Application\Merging\MergedContacts;
use Yiggle\Hive\Crm\Application\People\PeopleInterface;
use Yiggle\Hive\Crm\Application\People\Person;
use Yiggle\Hive\Crm\Domain\Event\MailConsentGivenEvent;
use Yiggle\Hive\Crm\Domain\Event\MailConsentWithdrawnEvent;
use Yiggle\Hive\Crm\Domain\Model\MailConsent;
use Yiggle\Hive\Crm\Domain\Repository\MailConsentRepositoryInterface;

/**
 * What a person said last counts, whichever of their contacts they said it as.
 *
 * @internal
 */
final readonly class MailConsents implements MailConsentsInterface, MailingsInterface
{
    public function __construct(
        private MailConsentRepositoryInterface $consents,
        private MergedContacts $merged,
        private PeopleInterface $people,
        private WithdrawLinkInterface $link,
        private EventDispatcherInterface $events,
        private ClockInterface $clock,
    ) {
    }

    /**
     * What they said last, given or withdrawn.
     */
    public function lastOf(string $contactId): ?MailConsent
    {
        return $this->consents->ofContacts($this->merged->allOf($this->merged->headOf($contactId)))[0] ?? null;
    }

    /**
     * @param list<string>|null $among
     *
     * @return list<string> the contacts that stand for them
     */
    public function whoMayBeMailed(?array $among): array
    {
        $consents = $this->consents->ofContacts($among);
        $heads = $this->merged->headsOf(array_map(static fn (MailConsent $consent): string => $consent->getContactId(), $consents));
        $last = [];
        foreach ($consents as $consent) {
            $last[$heads[$consent->getContactId()]] ??= $consent;
        }

        return array_map(strval(...), array_keys(array_filter($last, static fn (MailConsent $consent): bool => $consent->getWithdrawnAt() === null)));
    }

    public function linkOf(string $contactId): ?string
    {
        $consent = $this->lastOf($contactId);

        return $consent === null ? null : $this->link->of($consent);
    }

    #[\Override]
    public function of(string $contactId): ?Mailing
    {
        $consent = $this->lastOf($contactId);

        return $consent === null || $consent->getWithdrawnAt() !== null ? null : new Mailing($consent->getWords(), $this->link->of($consent));
    }

    public function give(MailConsent $consent, Person $person): void
    {
        $this->consents->save($consent);
        $this->events->dispatch(new MailConsentGivenEvent($person->id, (string) $person->email, $consent->getWords(), $consent->getGivenAt()));
    }

    public function withdrawOf(string $contactId): void
    {
        $open = array_values(array_filter($this->consents->ofContacts($this->merged->allOf($this->merged->headOf($contactId))), static fn (MailConsent $consent): bool => $consent->getWithdrawnAt() === null));
        if ($open === []) {
            return;
        }
        $now = $this->clock->now();
        array_walk($open, static fn (MailConsent $consent) => $consent->withdraw($now));
        $this->consents->save(...$open);
        foreach (array_unique(array_map(static fn (MailConsent $consent): string => $consent->getContactId(), $open)) as $id) {
            $this->events->dispatch(new MailConsentWithdrawnEvent($id, (string) $this->people->find($id)?->email, $now));
        }
    }

    #[\Override]
    public function mayBeMailed(string $email): bool
    {
        return $this->openOf($email) !== null;
    }

    #[\Override]
    public function withdrawUrl(string $email): ?string
    {
        $consent = $this->openOf($email);

        return $consent === null ? null : $this->link->of($consent);
    }

    #[\Override]
    public function withdraw(string $email): void
    {
        $person = $this->people->ofEmail($email);
        $person === null || $this->withdrawOf($person->id);
    }

    private function openOf(string $email): ?MailConsent
    {
        $person = $this->people->ofEmail($email);
        $consent = $person === null ? null : $this->lastOf($person->id);

        return $consent?->getWithdrawnAt() === null ? $consent : null;
    }
}
