<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Model;

use Doctrine\Common\Collections\Collection;

/**
 * @internal
 */
final class SkuClaims
{
    private function __construct()
    {
    }

    /**
     * @param Collection<int, SkuClaim>                   $claims
     * @param array<string, string>                       $wanted sku => owner id
     * @param \Closure(string $claim, string $owner): SkuClaim $claim
     */
    public static function sync(Collection $claims, array $wanted, \Closure $claim): void
    {
        foreach ($claims->toArray() as $existing) {
            $owner = $wanted[$existing->getSku()] ?? null;
            if ($owner === null) {
                $claims->removeElement($existing);
                continue;
            }
            // Handing a number to another variant keeps its row, as removing and adding one key in a flush fails.
            $existing->handTo($owner);
            unset($wanted[$existing->getSku()]);
        }
        foreach ($wanted as $sku => $owner) {
            $claims->add($claim((string) $sku, $owner));
        }
    }

    /**
     * @param array<Variant> $variants
     *
     * @return array<string, string> sku => owner id
     *
     * @throws CatalogRuleViolation
     */
    public static function wanted(string $productId, ?string $productSku, array $variants): array
    {
        $wanted = $productSku === null ? [] : [
            $productSku => $productId,
        ];
        foreach ($variants as $variant) {
            $sku = $variant->getSku();
            if ($sku === null) {
                continue;
            }
            if (isset($wanted[$sku])) {
                throw CatalogRuleViolation::because('yiggle_hive.catalog.error.sku_taken', [
                    '{sku}' => $sku,
                ]);
            }
            $wanted[$sku] = $variant->getId();
        }

        return $wanted;
    }
}
