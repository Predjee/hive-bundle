<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Bulk;

use Yiggle\Hive\Catalog\Application\Category\Placements;
use Yiggle\Hive\Catalog\Application\Job\CatalogJobWorkerInterface;
use Yiggle\Hive\Catalog\Application\Job\ItemRefused;
use Yiggle\Hive\Catalog\Application\Product\CompletenessRecorder;
use Yiggle\Hive\Catalog\Application\Product\ValueWriter;
use Yiggle\Hive\Catalog\Application\Stock\StockWriter;
use Yiggle\Hive\Catalog\Domain\Model\CatalogJob;
use Yiggle\Hive\Catalog\Domain\Model\CatalogJobItem;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;

/**
 * Applies the job's bulk operation to one product.
 *
 * @internal
 */
final readonly class BulkEditWorker implements CatalogJobWorkerInterface
{
    public const string KIND = 'bulk_edit';

    public const string OPERATION = 'operation';

    public function __construct(
        private ProductRepositoryInterface $products,
        private BulkOperations $operations,
        private ValueWriter $values,
        private Placements $placements,
        private CompletenessRecorder $completeness,
        private StockWriter $stock,
    ) {
    }

    #[\Override]
    public static function kind(): string
    {
        return self::KIND;
    }

    #[\Override]
    public function work(CatalogJob $job, CatalogJobItem $item): void
    {
        $product = $this->products->get($item->getSubject()) ?? throw new ItemRefused('yiggle_hive.catalog.bulk.error.gone');
        $input = $job->getInput();
        $values = \is_array($input['values'] ?? null) ? $input['values'] : [];
        unset($input['values']);
        try {
            $this->operations->get(\is_string($input[self::OPERATION] ?? null) ? $input[self::OPERATION] : '')
                ->apply(new ProductEditor($product, $job->getLocale(), $this->values, $this->placements, $this->stock), new BulkInput($input, $values));
        } catch (BulkRefusal $refusal) {
            throw new ItemRefused($refusal->translationKey, $refusal->parameters);
        }
        $this->completeness->refresh($product);
    }
}
