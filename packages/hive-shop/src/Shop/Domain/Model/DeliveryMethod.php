<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain\Model;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
use Yiggle\Hive\Catalog\Domain\Model\Labels;
use Yiggle\Hive\Shared\Domain\Tax\TaxCategory;
use Yiggle\Hive\Shop\Domain\DeliveryRate;
use Yiggle\Hive\Shop\Domain\DeliveryWay;
use Yiggle\Hive\Shop\Domain\ShippingChoice;

/**
 * How a customer can get the goods, and what that costs per country.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_shop_delivery_methods')]
final class DeliveryMethod
{
    #[ORM\Id]
    #[ORM\Column(name: 'id', length: 36)]
    private string $id;

    /**
     * @var array<string, string> by locale
     */
    #[ORM\Column(name: 'names', type: 'json')]
    private array $names;

    /**
     * Null follows the goods that are sent.
     */
    #[ORM\Column(name: 'tax_category', length: 20, nullable: true, enumType: TaxCategory::class)]
    private ?TaxCategory $taxCategory = null;

    /**
     * @var list<array<string, mixed>>
     */
    #[ORM\Column(name: 'rates', type: 'json')]
    private array $rates = [];

    #[ORM\Column(name: 'position', type: 'integer')]
    private int $position = 0;

    #[ORM\Column(name: 'is_active', type: 'boolean')]
    private bool $active = true;

    #[ORM\Column(name: 'before_payment', type: 'boolean')]
    private bool $beforePayment = false;

    #[ORM\Column(name: 'shipping_service', length: ShippingChoice::MAX_SERVICE_LENGTH, nullable: true)]
    private ?string $shippingService = null;

    #[ORM\Column(name: 'shipping_option', length: ShippingChoice::MAX_OPTION_LENGTH, nullable: true)]
    private ?string $shippingOption = null;

    #[ORM\Column(name: 'to_pickup_point', type: 'boolean', options: [
        'default' => false,
    ])]
    private bool $toPickupPoint = false;

    public function __construct(
        Labels $names,
        #[ORM\Column(name: 'way', length: 20, enumType: DeliveryWay::class)]
        private DeliveryWay $way,
        #[ORM\Column(name: 'currency', length: 3)]
        private string $currency,
    ) {
        $this->id = Uuid::v7()->toRfc4122();
        $this->names = $names->all();
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getNames(): Labels
    {
        return Labels::of($this->names);
    }

    public function rename(Labels $names): void
    {
        $this->names = $names->all();
    }

    public function getWay(): DeliveryWay
    {
        return $this->way;
    }

    public function deliverBy(DeliveryWay $way): void
    {
        $this->way = $way;
    }

    public function getTaxCategory(): ?TaxCategory
    {
        return $this->taxCategory;
    }

    public function tax(?TaxCategory $category): void
    {
        $this->taxCategory = $category;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    /**
     * @return list<DeliveryRate>
     */
    public function getRates(): array
    {
        return array_map(DeliveryRate::fromArray(...), $this->rates);
    }

    /**
     * @param list<DeliveryRate> $rates
     */
    public function charge(array $rates, string $currency): void
    {
        $this->rates = array_map(static fn (DeliveryRate $rate): array => $rate->toArray(), $rates);
        $this->currency = $currency;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function moveTo(int $position): void
    {
        $this->position = $position;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function activate(bool $active): void
    {
        $this->active = $active;
    }

    /**
     * Whether an order to be paid by transfer or in cash is got ready before the money is in, such as one paid for when
     * it is collected.
     */
    public function isBeforePayment(): bool
    {
        return $this->beforePayment;
    }

    public function startBeforePayment(bool $before): void
    {
        $this->beforePayment = $before;
    }

    /**
     * Null when somebody makes the label by hand, and for what is collected.
     */
    public function getShipping(): ?ShippingChoice
    {
        return $this->way === DeliveryWay::PickUp || $this->shippingService === null || $this->shippingOption === null ? null : new ShippingChoice($this->shippingService, $this->shippingOption, $this->toPickupPoint);
    }

    public function shipWith(?ShippingChoice $choice): void
    {
        $this->shippingService = $choice?->service;
        $this->shippingOption = $choice?->option;
        $this->toPickupPoint = $choice !== null && $choice->toPickupPoint;
    }

    /**
     * Null when it does not go to the country, or not with goods this heavy. Collecting costs nothing, wherever the customer lives.
     */
    public function costTo(string $country, int $goodsMinor, int $grams = 0): ?int
    {
        if ($this->way === DeliveryWay::PickUp) {
            return 0;
        }
        $rates = array_filter($this->getRates(), static fn (DeliveryRate $rate): bool => \in_array($country, $rate->countries, true))
            ?: array_filter($this->getRates(), static fn (DeliveryRate $rate): bool => $rate->countries === []);
        $rates = array_filter($rates, static fn (DeliveryRate $rate): bool => $rate->carries($grams));
        // The lightest parcel the goods fit in.
        usort($rates, static fn (DeliveryRate $a, DeliveryRate $b): int => ($a->maxGrams ?? \PHP_INT_MAX) <=> ($b->maxGrams ?? \PHP_INT_MAX));

        return ($rates[0] ?? null)?->costFor($goodsMinor);
    }
}
