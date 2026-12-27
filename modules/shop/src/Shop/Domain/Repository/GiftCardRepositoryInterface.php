<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain\Repository;

use Yiggle\Hive\Shop\Domain\Model\GiftCard;

/**
 * @internal
 */
interface GiftCardRepositoryInterface
{
    public function get(string $id): ?GiftCard;

    /**
     * @param string $code as it is written
     */
    public function ofCode(string $code): ?GiftCard;

    /**
     * @return list<GiftCard> the newest first
     */
    public function all(): array;

    /**
     * Whether there is any, so a shop without them asks nobody for a code.
     */
    public function exist(): bool;

    /**
     * @return list<GiftCard> bought with this order
     */
    public function soldWith(string $submissionUuid): array;

    /**
     * What orders paid with one.
     *
     * @return list<GiftCard>
     */
    public function usedFor(string $submissionUuid): array;

    /**
     * @param list<string> $emails
     *
     * @return list<GiftCard>
     */
    public function ofEmails(array $emails): array;

    public function add(GiftCard $card): void;

    /**
     * Stores it now.
     */
    public function save(GiftCard ...$cards): void;

    /**
     * One at a time per card, so nobody spends the same money twice.
     *
     * @template T
     *
     * @param callable(GiftCard): T $change
     *
     * @return T|null null when the card is gone
     */
    public function change(string $id, callable $change): mixed;
}
