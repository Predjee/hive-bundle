<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\Application\Login;

use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Account\Domain\Model\AccountKey;
use Yiggle\Hive\Account\Domain\Model\AccountKeyKind;
use Yiggle\Hive\Account\Domain\Repository\AccountKeyRepositoryInterface;

/**
 * @internal
 */
final readonly class AccountKeys
{
    public const int LINK_MINUTES = 15;

    public function __construct(
        private AccountKeyRepositoryInterface $keys,
        private ClockInterface $clock,
        #[Autowire(param: 'yiggle_hive.account.days')]
        private int $days,
    ) {
    }

    /**
     * @return string the token for the link in the mail
     */
    public function link(string $contactId): string
    {
        return $this->make(AccountKeyKind::Link, $contactId, \sprintf('+%d minutes', self::LINK_MINUTES));
    }

    public function isOpen(string $linkToken): bool
    {
        return $this->contactOf(AccountKeyKind::Link, $linkToken) !== null;
    }

    /**
     * Uses the link up.
     *
     * @return string|null the token of this browser, null for a link that was used, is too old or never was
     */
    public function enter(string $linkToken): ?string
    {
        $key = $this->find(AccountKeyKind::Link, $linkToken);

        return $key !== null && $this->keys->take($key) ? $this->make(AccountKeyKind::Visit, $key->getContactId(), \sprintf('+%d days', $this->days)) : null;
    }

    public function contactOfVisit(string $visitToken): ?string
    {
        return $this->contactOf(AccountKeyKind::Visit, $visitToken);
    }

    public function leave(string $visitToken): void
    {
        $key = $this->find(AccountKeyKind::Visit, $visitToken);
        $key === null || $this->keys->take($key);
    }

    public function cleanUp(): int
    {
        return $this->keys->removeExpired($this->clock->now());
    }

    private function contactOf(AccountKeyKind $kind, string $token): ?string
    {
        return $this->find($kind, $token)?->getContactId();
    }

    private function find(AccountKeyKind $kind, string $token): ?AccountKey
    {
        $key = $this->keys->find(self::hash($token));

        return $key?->opens($kind, $this->clock->now()) === true ? $key : null;
    }

    private function make(AccountKeyKind $kind, string $contactId, string $lifetime): string
    {
        $token = bin2hex(random_bytes(32));
        $this->keys->add(new AccountKey(self::hash($token), $kind, $contactId, $this->clock->now()->modify($lifetime)));

        return $token;
    }

    private static function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
