<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Transfer;

use Yiggle\Hive\Catalog\Application\Admin\ProductExtensions;
use Yiggle\Hive\Catalog\Application\Job\CatalogJobWorkerInterface;
use Yiggle\Hive\Catalog\Application\Job\ItemRefused;
use Yiggle\Hive\Catalog\Application\Product\ChangeFields;
use Yiggle\Hive\Catalog\Application\Product\ProductChange;
use Yiggle\Hive\Catalog\Application\Product\ProductSearchTexts;
use Yiggle\Hive\Catalog\Application\Stock\StockWriter;
use Yiggle\Hive\Catalog\Application\Website\WebsitePublicationInterface;
use Yiggle\Hive\Catalog\Domain\AttributeType\InvalidAttributeInput;
use Yiggle\Hive\Catalog\Domain\Model\CatalogJob;
use Yiggle\Hive\Catalog\Domain\Model\CatalogJobItem;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductLevel;
use Yiggle\Hive\Catalog\Domain\Model\Variant;

/**
 * Imports one row: a product without a parent, a variant with one. It makes what is not there yet and changes what is;
 * it never removes a product or a variant.
 *
 * @internal
 */
final readonly class ImportWorker implements CatalogJobWorkerInterface
{
    public const string KIND = 'import';

    public const string COLUMNS = 'columns';

    public const string PRODUCTS = 'products';

    /**
     * Every product and variant in the file, for the links between them.
     */
    public const string LINKABLE = 'linkable';

    /**
     * Whether a name that is no choice yet becomes one.
     */
    public const string NEW_CHOICES = 'newChoices';

    public const string CELLS = 'cells';

    public const string LABEL = 'label';

    public function __construct(
        private ImportTargets $targets,
        private ImportWriter $writer,
        private StockWriter $stock,
        private ProductSearchTexts $searchTexts,
        private ProductExtensions $extensions,
        private WebsitePublicationInterface $website,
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
        $cells = array_map(strval(...), \is_array($item->getData()[self::CELLS] ?? null) ? array_filter($item->getData()[self::CELLS], is_scalar(...)) : []);
        $columns = array_map(TransferColumn::fromArray(...), array_filter(\is_array($job->getInput()[self::COLUMNS] ?? null) ? $job->getInput()[self::COLUMNS] : [], is_array(...)));
        $expected = $job->isTrial() ? array_values(array_filter((array) ($job->getInput()[self::LINKABLE] ?? []), is_string(...))) : [];
        try {
            $cells = $this->targets->resolved($cells, $columns, $expected, ($job->getInput()[self::NEW_CHOICES] ?? false) === true ? $job->getLocale() : null);
            $parent = $cells[TransferColumn::PARENT] ?? '';
            $parent === '' ? $this->product($job, $cells, $columns) : $this->variant($job, $cells, $columns, $parent);
        } catch (CatalogRuleViolation|InvalidAttributeInput $refused) {
            throw ItemRefused::from($refused);
        }
    }

    /**
     * @param array<string, string>         $cells
     * @param array<string, TransferColumn> $columns
     */
    private function product(CatalogJob $job, array $cells, array $columns): void
    {
        $product = $this->targets->product($cells[TransferColumn::EXTERNAL_ID] ?? '', $cells[TransferColumn::SKU] ?? '');
        $type = $this->targets->type($cells[TransferColumn::PRODUCT_TYPE] ?? '', $product);
        $identity = array_filter([
            'sku' => $cells[TransferColumn::SKU] ?? '',
            'externalId' => $cells[TransferColumn::EXTERNAL_ID] ?? '',
        ], static fn (string $value): bool => $value !== '');
        if (($cells[TransferColumn::ENABLED] ?? '') !== '') {
            $identity['enabled'] = CellCodec::bool($cells[TransferColumn::ENABLED], true);
        }
        $categories = ($cells[TransferColumn::CATEGORIES] ?? '') === '' ? null : $this->targets->categoryIds($cells[TransferColumn::CATEGORIES]);
        $payloads = ImportPayloads::of($cells, $columns, $type, $type->productLevel(), $job->getLocale(), $identity);
        $written = $this->writer->product($product, $type, $payloads, $categories);
        if ($written === null) {
            return;
        }
        $this->website->productChanged($written);
        $this->count($written, null, $cells);
        $this->extensions->import($written->getId(), $written->getId(), self::itemCells($cells, $columns), $job->getLocale());
        foreach ($payloads as $locale => $payload) {
            $this->searchTexts->apply($written, ProductChange::of($payload, (string) $locale));
        }
    }

    /**
     * @param array<string, string>         $cells
     * @param array<string, TransferColumn> $columns
     */
    private function variant(CatalogJob $job, array $cells, array $columns, string $parent): void
    {
        $product = $this->targets->parent($parent);
        if ($product === null) {
            // A trial keeps nothing, so a product made by an earlier row of the file does not exist yet.
            if ($job->isTrial() && \in_array($parent, (array) ($job->getInput()[self::PRODUCTS] ?? []), true)) {
                return;
            }

            throw new ItemRefused('yiggle_hive.catalog.transfer.error.no_parent', [
                '{parent}' => $parent,
            ]);
        }
        $variant = $this->targets->variant($product, $cells[TransferColumn::EXTERNAL_ID] ?? '', $cells[TransferColumn::SKU] ?? '');
        $identity = [
            'sku' => ($cells[TransferColumn::SKU] ?? '') ?: $variant?->getSku(),
            'externalId' => ($cells[TransferColumn::EXTERNAL_ID] ?? '') ?: $variant?->getExternalId(),
            'enabled' => CellCodec::bool($cells[TransferColumn::ENABLED] ?? '', $variant?->isEnabled() ?? true),
        ];
        $written = $this->writer->variant($product, $variant, ImportPayloads::of($cells, $columns, $product->getProductType(), ProductLevel::Variant, $job->getLocale(), $identity));
        $this->website->productChanged($product);
        $this->count($product, $written, $cells);
        if ($written !== null) {
            $this->extensions->import($product->getId(), $written->getId(), self::itemCells($cells, $columns), $job->getLocale());
        }
    }

    /**
     * @param array<string, string>         $cells
     * @param array<string, TransferColumn> $columns
     *
     * @return array<string, ?string> the cells of other slices' fields, null when empty
     */
    private static function itemCells(array $cells, array $columns): array
    {
        $given = [];
        foreach ($cells as $key => $cell) {
            $column = $columns[$key] ?? null;
            if ($column !== null && $column->isItemField()) {
                $given[$column->field] = trim($cell) === '' ? null : trim($cell);
            }
        }

        return $given;
    }

    /**
     * Only when the file has the column; an empty cell stops counting, as on the product page. A product with variants
     * is counted per variant, so its own row leaves an empty cell alone.
     *
     * @param array<string, string> $cells
     *
     * @throws CatalogRuleViolation
     */
    private function count(Product $product, ?Variant $variant, array $cells): void
    {
        if (! \array_key_exists(TransferColumn::STOCK, $cells) || ($variant === null && $product->getProductType()->hasVariants() && trim($cells[TransferColumn::STOCK]) === '')) {
            return;
        }
        $this->stock->count($product, $variant, ChangeFields::count($cells, TransferColumn::STOCK));
    }
}
