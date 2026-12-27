<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Check;

use CmsIg\Seal\EngineInterface;
use Yiggle\Hive\Catalog\Application\Search\CatalogIndexFields;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;
use Yiggle\Hive\Shared\Application\Check\CheckResult;
use Yiggle\Hive\Shared\Application\Check\SetupCheckInterface;

/**
 * Whether the catalogue's search index exists and holds the products. It fills itself as products change; a site
 * that had products before its index, or lost the index, needs one reindex.
 *
 * @internal
 */
final readonly class CatalogIndexCheck implements SetupCheckInterface
{
    private const string LABEL = 'Catalogue search index';

    private const string REINDEX = 'bin/console cmsig:seal:reindex --index=' . CatalogIndexFields::INDEX;

    public function __construct(
        private ProductRepositoryInterface $products,
        private ?EngineInterface $engine = null,
    ) {
    }

    #[\Override]
    public function check(): array
    {
        if ($this->engine === null) {
            return [CheckResult::skipped(self::LABEL, 'No search engine is configured; category pages list products without filters and the product search finds nothing.')];
        }
        $products = \count($this->products->ids());
        if (! $this->engine->existIndex(CatalogIndexFields::INDEX)) {
            if ($products === 0) {
                return [CheckResult::ok(self::LABEL, 'It is made with the first product.')];
            }

            return [CheckResult::error(self::LABEL, 'The index does not exist; run ' . self::REINDEX . '.')];
        }
        $documents = $this->engine->createSearchBuilder(CatalogIndexFields::INDEX)->limit(1)->getResult()->total();
        if ($products > 0 && $documents === 0) {
            return [CheckResult::warning(self::LABEL, \sprintf('The index is empty while there are %d products; run %s.', $products, self::REINDEX))];
        }

        return [CheckResult::ok(self::LABEL, \sprintf('%d documents for %d products.', $documents, $products))];
    }
}
