<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain\Model;

use Doctrine\ORM\Mapping as ORM;
use Yiggle\Hive\Shop\Domain\AgreementScope;

/**
 * For whom something counts, and on which products.
 *
 * @internal
 */
trait Covering
{
    /**
     * Null for everybody.
     */
    #[ORM\Column(name: 'group_id', length: 190, nullable: true)]
    private ?string $groupId = null;

    #[ORM\Column(name: 'scope', length: 20, enumType: AgreementScope::class)]
    private AgreementScope $scope = AgreementScope::Everything;

    /**
     * @var list<string> keys of collections or ids of products
     */
    #[ORM\Column(name: 'covered', type: 'json')]
    private array $covered = [];

    #[\Override]
    public function getGroupId(): ?string
    {
        return $this->groupId;
    }

    /**
     * @param string|null $groupId null for everybody
     */
    #[\Override]
    public function agreeWith(?string $groupId): void
    {
        $this->groupId = $groupId;
    }

    /**
     * @param list<string> $groupIds the groups somebody is in
     */
    #[\Override]
    public function countsFor(array $groupIds): bool
    {
        return $this->groupId === null || \in_array($this->groupId, $groupIds, true);
    }

    #[\Override]
    public function getScope(): AgreementScope
    {
        return $this->scope;
    }

    /**
     * @return list<string> keys of collections or ids of products
     */
    #[\Override]
    public function getCovered(): array
    {
        return $this->covered;
    }

    /**
     * @param list<string> $covered keys of collections or ids of products; none for everything
     */
    #[\Override]
    public function cover(AgreementScope $scope, array $covered = []): void
    {
        $this->scope = $scope;
        $this->covered = $scope === AgreementScope::Everything ? [] : array_values(array_unique($covered));
    }

    /**
     * @param list<string> $collections the keys of the collections the product is in
     */
    #[\Override]
    public function covers(string $productId, array $collections): bool
    {
        return match ($this->scope) {
            AgreementScope::Everything => true,
            AgreementScope::Collections => array_intersect($this->covered, $collections) !== [],
            AgreementScope::Products => \in_array($productId, $this->covered, true),
        };
    }
}
