<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain\Repository;

use Yiggle\Hive\Shop\Domain\Model\PriceAgreement;

/**
 * @internal
 */
interface PriceAgreementRepositoryInterface
{
    public function get(string $id): ?PriceAgreement;

    /**
     * @return list<PriceAgreement> by name
     */
    public function all(): array;

    /**
     * @return list<PriceAgreement> those that count, in the currency
     */
    public function active(string $currency): array;

    public function add(PriceAgreement $agreement): void;

    public function remove(PriceAgreement $agreement): void;
}
