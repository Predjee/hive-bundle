<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Fit;

use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Catalog\Application\Website\CatalogUrlsInterface;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;

/**
 * What a product fits, and whether it fits the one a visitor has.
 *
 * @internal
 */
final readonly class ProductFits
{
    /**
     * Named on the page of a product; the finder there answers for any other.
     */
    private const int NAMED = 100;

    public function __construct(
        private FitProperties $fits,
        private SubjectsInterface $subjects,
        private Finder $finder,
        private CatalogUrlsInterface $urls,
    ) {
    }

    /**
     * @return list<FitView>
     */
    public function of(ProductView $product): array
    {
        $views = [];
        foreach ($this->fits->all() as $code => $attribute) {
            $view = isset($product->values()[$code]) ? $this->view($attribute, $product) : null;
            if ($view !== null) {
                $views[] = $view;
            }
        }

        return $views;
    }

    /**
     * @return list<string> the codes of the properties that say what a product fits
     */
    public function codes(): array
    {
        return array_keys($this->fits->all());
    }

    public function fits(ProductView $product, string $code, string $subjectId): bool
    {
        $attribute = $this->fits->all([$code])[$code] ?? null;
        if ($attribute === null || ! isset($product->values()[$code])) {
            return false;
        }
        $named = $product->linkedIn($code);

        return $named === [] ? self::fitsAll($attribute) : \in_array($subjectId, $named, true);
    }

    private function view(Attribute $attribute, ProductView $product): ?FitView
    {
        $code = $attribute->getCode()->value;
        $named = $product->linkedIn($code);
        $fitsAll = $named === [] && self::fitsAll($attribute);
        if ($named === [] && ! $fitsAll) {
            return null;
        }
        $subjects = $this->subjects->named($this->fits->search($attribute, $product->locale), $named, self::NAMED);

        return new FitView($code, $product->label($code), $this->finder->asks($attribute, $product->locale), $fitsAll, array_map(fn (Subject $subject): Subject => new Subject($subject->id, $subject->name, $this->urls->url(CatalogAdminKeys::RESOURCE_KEY_PRODUCTS, $subject->id, $product->locale)), $subjects), \count($named));
    }

    private static function fitsAll(Attribute $attribute): bool
    {
        return $attribute->getSettings()->bool(FitProperties::FITS_ALL);
    }
}
