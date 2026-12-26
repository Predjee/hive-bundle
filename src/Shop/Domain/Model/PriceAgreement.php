<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain\Model;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
use Yiggle\Hive\Shop\Domain\AgreedStep;
use Yiggle\Hive\Shop\Domain\AgreementScope;

/**
 * Other prices for a group of customers, or for everybody who orders more at once.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_shop_price_agreements')]
final class PriceAgreement
{
    #[ORM\Id]
    #[ORM\Column(name: 'id', length: 36)]
    private string $id;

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

    /**
     * @var list<array{from: int, percent?: int, amount?: int}>
     */
    #[ORM\Column(name: 'steps', type: 'json')]
    private array $steps = [];

    #[ORM\Column(name: 'is_active', type: 'boolean')]
    private bool $active = true;

    public function __construct(
        #[ORM\Column(name: 'name', length: 190)]
        private string $name,
        #[ORM\Column(name: 'currency', length: 3)]
        private string $currency,
    ) {
        $this->id = Uuid::v7()->toRfc4122();
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function rename(string $name): void
    {
        $this->name = $name;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    public function getGroupId(): ?string
    {
        return $this->groupId;
    }

    /**
     * @param string|null $groupId null for everybody
     */
    public function agreeWith(?string $groupId): void
    {
        $this->groupId = $groupId;
    }

    /**
     * @param list<string> $groupIds the groups somebody is in
     */
    public function countsFor(array $groupIds): bool
    {
        return $this->groupId === null || \in_array($this->groupId, $groupIds, true);
    }

    public function getScope(): AgreementScope
    {
        return $this->scope;
    }

    /**
     * @return list<string> keys of collections or ids of products
     */
    public function getCovered(): array
    {
        return $this->covered;
    }

    /**
     * @param list<string> $covered keys of collections or ids of products; none for everything
     */
    public function cover(AgreementScope $scope, array $covered = []): void
    {
        $this->scope = $scope;
        $this->covered = $scope === AgreementScope::Everything ? [] : array_values(array_unique($covered));
    }

    /**
     * @param list<string> $collections the keys of the collections the product is in
     */
    public function covers(string $productId, array $collections): bool
    {
        return match ($this->scope) {
            AgreementScope::Everything => true,
            AgreementScope::Collections => array_intersect($this->covered, $collections) !== [],
            AgreementScope::Products => \in_array($productId, $this->covered, true),
        };
    }

    /**
     * @return list<AgreedStep> from few units to many
     */
    public function getSteps(): array
    {
        return array_map(AgreedStep::fromArray(...), $this->steps);
    }

    /**
     * @param list<AgreedStep> $steps
     */
    public function charge(array $steps, string $currency): void
    {
        usort($steps, static fn (AgreedStep $one, AgreedStep $other): int => $one->from <=> $other->from);
        $this->steps = array_map(static fn (AgreedStep $step): array => $step->toArray(), $steps);
        $this->currency = $currency;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function activate(bool $active): void
    {
        $this->active = $active;
    }
}
