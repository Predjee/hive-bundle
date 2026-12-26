<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Admin\Agreement;

use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Shop\Application\Admin\ShopAdminKeys;
use Yiggle\Hive\Shop\Domain\AgreementScope;
use Yiggle\Hive\Shop\Domain\CoveringInterface;

/**
 * For whom something counts and on what, between the form and the record.
 *
 * @internal
 */
final class CoveringFields
{
    public const string ERROR = 'yiggle_hive.shop.agreement.error.';

    private function __construct()
    {
    }

    /**
     * @throws CatalogRuleViolation
     */
    public static function apply(CoveringInterface $record, CoveringInput $input): void
    {
        if ($input->group !== null) {
            $record->agreeWith(\in_array($input->group, ['', ShopAdminKeys::AGREEMENT_WITH_EVERYBODY], true) ? null : $input->group);
        }
        $scope = AgreementScope::tryFrom($input->scope ?? '') ?? $record->getScope();
        $record->cover($scope, self::covered($record, $input, $scope));
    }

    /**
     * @return list<string>
     *
     * @throws CatalogRuleViolation
     */
    private static function covered(CoveringInterface $record, CoveringInput $input, AgreementScope $scope): array
    {
        $kept = $scope === $record->getScope() ? $record->getCovered() : [];

        return match ($scope) {
            AgreementScope::Everything => [],
            AgreementScope::Collections => ($input->collections ?? $kept) ?: throw CatalogRuleViolation::at('collections', self::ERROR . 'collections_required'),
            AgreementScope::Products => ($input->products ?? $kept) ?: throw CatalogRuleViolation::at('products', self::ERROR . 'products_required'),
        };
    }

    /**
     * @return array{group: string, scope: string, collections: list<string>, products: list<string>}
     */
    public static function of(CoveringInterface $record): array
    {
        return [
            'group' => $record->getGroupId() ?? ShopAdminKeys::AGREEMENT_WITH_EVERYBODY,
            'scope' => $record->getScope()->value,
            'collections' => $record->getScope() === AgreementScope::Collections ? $record->getCovered() : [],
            'products' => $record->getScope() === AgreementScope::Products ? $record->getCovered() : [],
        ];
    }
}
