<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin;

use Yiggle\Hive\Shared\Domain\WholeNumber;
use Yiggle\Hive\Ticket\Domain\Period;

/**
 * @internal
 */
final readonly class KindInput
{
    public string $id;

    public string $name;

    public string $description;

    public mixed $price;

    public ?int $places;

    public ?int $daysValid;

    public bool $extra;

    public bool $needsTicket;

    public bool $onSale;

    public ?string $saleFrom;

    public ?string $saleUntil;

    /**
     * @var array<string, array{times: int|null, per: Period}> by part
     */
    public array $access;

    /**
     * @var list<string> article numbers in the shop
     */
    public array $skus;

    /**
     * @param array<mixed> $data
     */
    private function __construct(array $data)
    {
        $access = [];
        foreach (OccasionInput::records($data, 'access') as $one) {
            $access[OccasionInput::text($one, 'part')] = [
                'times' => WholeNumber::of($one['times'] ?? null),
                'per' => Period::tryFrom(OccasionInput::text($one, 'per')) ?? Period::Total,
            ];
        }
        $this->id = OccasionInput::text($data, 'id');
        $this->name = OccasionInput::text($data, 'name');
        $this->description = OccasionInput::text($data, 'description');
        $this->price = $data['price'] ?? null;
        $this->places = WholeNumber::of($data['places'] ?? null);
        $this->daysValid = WholeNumber::of($data['daysValid'] ?? null);
        $this->extra = ($data['extra'] ?? false) === true;
        $this->needsTicket = ($data['needsTicket'] ?? false) === true;
        $this->saleFrom = OccasionInput::text($data, 'saleFrom') ?: null;
        $this->saleUntil = OccasionInput::text($data, 'saleUntil') ?: null;
        $this->onSale = ($data['onSale'] ?? true) !== false;
        $this->access = $access;
        $this->skus = array_values(array_filter(array_map(static fn (mixed $sku): string => \is_scalar($sku) ? trim((string) $sku) : '', \is_array($data['skus'] ?? null) ? $data['skus'] : [])));
    }

    /**
     * @param array<mixed> $data
     */
    public static function of(array $data): self
    {
        return new self($data);
    }
}
