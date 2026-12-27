<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain;

/**
 * Something that counts for some customers, on some products.
 *
 * @internal
 */
interface CoveringInterface
{
    /**
     * Null for everybody.
     */
    public function getGroupId(): ?string;

    /**
     * @param list<string> $groupIds the groups somebody is in
     */
    public function countsFor(array $groupIds): bool;

    public function getScope(): AgreementScope;

    /**
     * @return list<string> keys of collections or ids of products
     */
    public function getCovered(): array;

    /**
     * @param string|null $groupId null for everybody
     */
    public function agreeWith(?string $groupId): void;

    /**
     * @param list<string> $covered keys of collections or ids of products; none for everything
     */
    public function cover(AgreementScope $scope, array $covered = []): void;

    /**
     * @param list<string> $collections the keys of the collections the product is in
     */
    public function covers(string $productId, array $collections): bool;
}
