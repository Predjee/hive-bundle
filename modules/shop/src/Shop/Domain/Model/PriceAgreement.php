<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain\Model;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
use Yiggle\Hive\Shop\Domain\AgreedStep;
use Yiggle\Hive\Shop\Domain\CoveringInterface;

/**
 * Other prices for a group of customers, or for everybody who orders more at once.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_shop_price_agreements')]
final class PriceAgreement implements CoveringInterface
{
    use Covering;

    #[ORM\Id]
    #[ORM\Column(name: 'id', length: 36)]
    private string $id;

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
