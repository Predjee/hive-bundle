<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Admin\Agreement;

use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Shop\Application\Admin\ShopAdminKeys;
use Yiggle\Hive\Shop\Application\Price\Prices;
use Yiggle\Hive\Shop\Application\Sale\Sales;
use Yiggle\Hive\Shop\Domain\AgreedStep;
use Yiggle\Hive\Shop\Domain\AgreementScope;
use Yiggle\Hive\Shop\Domain\Model\PriceAgreement;

/**
 * @internal
 */
final readonly class PriceAgreementMapper
{
    private const string ERROR = 'yiggle_hive.shop.agreement.error.';

    private const int MAX_NAME = 190;

    public function __construct(
        private Prices $prices,
        private Sales $sales,
    ) {
    }

    /**
     * @throws CatalogRuleViolation
     */
    public function create(PriceAgreementInput $input): PriceAgreement
    {
        $agreement = new PriceAgreement(self::name($input->name ?? ''), $this->prices->currency->code);
        $this->apply($agreement, $input);

        return $agreement;
    }

    /**
     * @throws CatalogRuleViolation
     */
    public function apply(PriceAgreement $agreement, PriceAgreementInput $input): void
    {
        if ($input->name !== null) {
            $agreement->rename(self::name($input->name));
        }
        if ($input->group !== null) {
            $agreement->agreeWith(\in_array($input->group, ['', ShopAdminKeys::AGREEMENT_WITH_EVERYBODY], true) ? null : $input->group);
        }
        self::cover($agreement, $input);
        if ($input->steps !== null) {
            $agreement->charge($this->steps($input->steps), $this->prices->currency->code);
        }
        $agreement->activate($input->active ?? $agreement->isActive());
        self::assertSaysSomething($agreement);
    }

    private static function name(string $entered): string
    {
        $name = trim($entered);

        return $name === '' ? throw CatalogRuleViolation::at('name', self::ERROR . 'name_required') : mb_strcut($name, 0, self::MAX_NAME);
    }

    private static function cover(PriceAgreement $agreement, PriceAgreementInput $input): void
    {
        $scope = AgreementScope::tryFrom($input->scope ?? '') ?? $agreement->getScope();
        $kept = $scope === $agreement->getScope() ? $agreement->getCovered() : [];
        $covered = match ($scope) {
            AgreementScope::Everything => [],
            AgreementScope::Collections => $input->collections ?? $kept,
            AgreementScope::Products => $input->products ?? $kept,
        };
        if ($scope !== AgreementScope::Everything && $covered === []) {
            throw CatalogRuleViolation::at($scope->value, self::ERROR . ($scope === AgreementScope::Products ? 'products_required' : 'collections_required'));
        }
        $agreement->cover($scope, $covered);
    }

    /**
     * @param list<array<string, mixed>> $entered
     *
     * @return list<AgreedStep>
     */
    private function steps(array $entered): array
    {
        $steps = [];
        foreach ($entered as $row) {
            $from = max(1, (int) (is_numeric($row['from'] ?? null) ? $row['from'] : 1));
            $text = \is_scalar($row['value'] ?? null) ? trim((string) $row['value']) : '';
            if (isset($steps[$from])) {
                throw CatalogRuleViolation::at('steps', self::ERROR . 'from_twice', [
                    '{from}' => (string) $from,
                ]);
            }
            $steps[$from] = new AgreedStep($from, $this->sales->read($text) ?? throw CatalogRuleViolation::at('steps', self::ERROR . 'no_value', [
                '{value}' => $text,
            ]));
        }

        return array_values($steps);
    }

    /**
     * One unit for everybody for less is a sale, which visitors are told about by other rules.
     */
    private static function assertSaysSomething(PriceAgreement $agreement): void
    {
        $steps = $agreement->getSteps();
        if ($steps === []) {
            throw CatalogRuleViolation::at('steps', self::ERROR . 'steps_required');
        }
        if ($agreement->getGroupId() === null && $steps[0]->from === 1) {
            throw CatalogRuleViolation::at('steps', self::ERROR . 'everybody_from_two');
        }
    }
}
