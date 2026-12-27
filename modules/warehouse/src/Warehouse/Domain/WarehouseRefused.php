<?php

declare(strict_types=1);

namespace Yiggle\Hive\Warehouse\Domain;

use Yiggle\Hive\Shared\Domain\Refusal\RefusedChangeInterface;

/**
 * The message is an `admin` translation key.
 *
 * @internal
 */
final class WarehouseRefused extends \DomainException implements RefusedChangeInterface
{
    private const string REASON = 'yiggle_hive.warehouse.error.';

    /**
     * @param array<string, string|int> $parameters
     */
    private function __construct(
        string $reason,
        private readonly string $field = '',
        private readonly array $parameters = [],
    ) {
        parent::__construct(self::REASON . $reason);
    }

    public static function noCode(): self
    {
        return new self('no_code', 'code');
    }

    public static function codeTaken(string $code): self
    {
        return new self('code_taken', 'code', [
            '{code}' => $code,
        ]);
    }

    public static function noSeries(): self
    {
        return new self('no_series', 'to');
    }

    public static function noPlace(string $code, string $field = 'place'): self
    {
        return new self('no_place', $field, [
            '{code}' => $code,
        ]);
    }

    public static function noProduct(): self
    {
        return new self('no_product', 'item');
    }

    public static function noUnits(): self
    {
        return new self('no_units', 'units');
    }

    public static function notSoMany(string $code, int $units): self
    {
        return new self('not_so_many', 'units', [
            '{code}' => $code,
            '{units}' => $units,
        ]);
    }

    public static function samePlace(): self
    {
        return new self('same_place', 'to');
    }

    public static function notEmpty(string $code): self
    {
        return new self('not_empty', '', [
            '{code}' => $code,
        ]);
    }

    #[\Override]
    public function property(): string
    {
        return $this->field;
    }

    #[\Override]
    public function parameters(): array
    {
        return $this->parameters;
    }
}
