<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Set;

use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;
use Yiggle\Hive\Catalog\Application\Admin\ItemField;
use Yiggle\Hive\Catalog\Application\Admin\ItemFieldsInterface;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Model\SetPart;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\SetPartRepositoryInterface;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormBuilder;
use Yiggle\Hive\Shared\Domain\Joined;

/**
 * *In this set* on what is sold: one part on each line, "2 x MUG-BLUE", by article number. Below the price, as few products are a set.
 *
 * @internal
 */
#[AsTaggedItem(priority: -50)]
final readonly class SetFields implements ItemFieldsInterface
{
    public const string PARTS = 'setParts';

    /**
     * The admin field that finds products and holds how many of each.
     */
    public const string TYPE = 'hive_set_parts';

    private const string LABEL = 'yiggle_hive.catalog.set.';

    public function __construct(
        private SetPartRepositoryInterface $parts,
        private ProductRepositoryInterface $products,
    ) {
    }

    #[\Override]
    public static function key(): string
    {
        return 'hive_catalog_set';
    }

    #[\Override]
    public function build(AdminFormBuilder $form): void
    {
        $form->field(self::PARTS, self::TYPE, self::LABEL . 'parts')->help(self::LABEL . 'parts_info')->colspan(12);
    }

    #[\Override]
    public function fields(): array
    {
        return [new ItemField(self::PARTS, self::LABEL . 'parts', 'set_parts')];
    }

    #[\Override]
    public function read(string $productId, array $itemIds, string $locale): array
    {
        $sets = $this->parts->ofSets($itemIds);
        $skus = $sets === [] ? [] : $this->products->skusOf(array_values(array_unique(array_merge(...array_map(static fn (array $parts): array => array_map(strval(...), array_keys($parts)), array_values($sets))))));

        $texts = [];
        foreach ($sets as $setId => $parts) {
            $texts[$setId][self::PARTS] = Joined::with("\n", array_map(static fn (int|string $partId, int $units): ?string => isset($skus[$partId]) ? $units . ' x ' . $skus[$partId] : null, array_keys($parts), $parts));
        }

        return $texts;
    }

    #[\Override]
    public function write(string $productId, string $itemId, array $data, string $locale): void
    {
        $product = \array_key_exists(self::PARTS, $data) ? $this->products->get($productId) : null;
        if ($product === null) {
            return;
        }
        $parts = $this->chosen(\is_scalar($data[self::PARTS]) ? (string) $data[self::PARTS] : '');
        $this->guard($itemId, $parts);
        $this->parts->replace($itemId, $product, $parts);
    }

    /**
     * @return array<string, int> units by item id
     *
     * @throws CatalogRuleViolation
     */
    private function chosen(string $text): array
    {
        $wanted = [];
        foreach (array_filter(array_map(trim(...), preg_split('/[\r\n;]+/', $text) ?: [])) as $line) {
            $units = preg_match('/^(\d{1,4})\s*[x×]\s+(.+)$/iu', $line, $match) === 1 ? (int) $match[1] : 1;
            $wanted[mb_strtolower($match[2] ?? $line)] = [$match[2] ?? $line, max(1, min(SetPart::MOST_UNITS, $units))];
        }
        $items = $wanted === [] ? [] : $this->products->itemsBySku(array_column($wanted, 0));
        $parts = [];
        foreach ($wanted as $key => [$sku, $units]) {
            $parts[$items[$key]['itemId'] ?? throw self::refused('unknown', $sku)] = $units;
        }

        return $parts;
    }

    /**
     * A set of sets, or a set in itself, has no end.
     *
     * @param array<string, int> $parts
     *
     * @throws CatalogRuleViolation
     */
    private function guard(string $itemId, array $parts): void
    {
        $partIds = array_map(strval(...), array_keys($parts));
        $sets = array_keys($this->parts->ofSets($partIds));
        if ($sets !== [] || isset($parts[$itemId]) || ($parts !== [] && $this->parts->setsWith([$itemId]) !== [])) {
            throw self::refused('nested', implode(', ', $this->products->skusOf($sets === [] ? [$itemId] : array_map(strval(...), $sets))));
        }
    }

    private static function refused(string $why, string $sku): CatalogRuleViolation
    {
        return CatalogRuleViolation::at(self::PARTS, self::LABEL . $why, [
            '{sku}' => $sku,
        ]);
    }
}
