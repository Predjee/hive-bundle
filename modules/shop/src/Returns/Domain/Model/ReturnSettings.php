<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\Domain\Model;

use Doctrine\ORM\Mapping as ORM;
use Yiggle\Hive\Catalog\Domain\Model\Labels;
use Yiggle\Hive\Returns\Domain\ReturnAddress;
use Yiggle\Hive\Shop\Domain\ShippingChoice;

/**
 * How this shop takes goods back; one record.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_return_settings')]
final class ReturnSettings
{
    public const string ID = 'returns';

    /**
     * What consumers have by law in the EU, and a common start elsewhere.
     */
    public const int DAYS = 14;

    public const int MAX_DAYS = 3650;

    public const int MAX_INSTRUCTIONS_LENGTH = 2000;

    #[ORM\Id]
    #[ORM\Column(name: 'id', length: 20)]
    private string $id = self::ID;

    #[ORM\Column(name: 'days', type: 'integer')]
    private int $days = self::DAYS;

    #[ORM\Column(name: 'on_site', type: 'boolean')]
    private bool $onSite = true;

    /**
     * @var array{name: string, street: string, postalCode: string, city: string}|null
     */
    #[ORM\Column(name: 'address', type: 'json', nullable: true)]
    private ?array $address = null;

    /**
     * @var array<string, string> by language
     */
    #[ORM\Column(name: 'instructions', type: 'json')]
    private array $instructions = [];

    #[ORM\Column(name: 'label_service', length: ShippingChoice::MAX_SERVICE_LENGTH, nullable: true)]
    private ?string $labelService = null;

    #[ORM\Column(name: 'label_option', length: ShippingChoice::MAX_OPTION_LENGTH, nullable: true)]
    private ?string $labelOption = null;

    /**
     * @param bool $onSite whether customers announce a return themselves
     */
    public function allow(int $days, bool $onSite): void
    {
        $this->days = max(1, min(self::MAX_DAYS, $days));
        $this->onSite = $onSite;
    }

    /**
     * @param ReturnAddress|null $address null for the address of the business
     */
    public function tell(?ReturnAddress $address, Labels $instructions): void
    {
        $this->address = $address?->toStore();
        $this->instructions = $instructions->all();
    }

    /**
     * @param ShippingChoice|null $label null when customers pay for the way back themselves
     */
    public function label(?ShippingChoice $label): void
    {
        $this->labelService = $label?->service;
        $this->labelOption = $label?->option;
    }

    public function getDays(): int
    {
        return $this->days;
    }

    public function isOnSite(): bool
    {
        return $this->onSite;
    }

    public function getAddress(): ?ReturnAddress
    {
        return $this->address === null ? null : new ReturnAddress(...$this->address);
    }

    public function getInstructions(): Labels
    {
        return Labels::of($this->instructions, self::MAX_INSTRUCTIONS_LENGTH);
    }

    public function getLabel(): ?ShippingChoice
    {
        return $this->labelService === null || $this->labelOption === null ? null : new ShippingChoice($this->labelService, $this->labelOption);
    }
}
