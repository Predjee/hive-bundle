<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\ProductFeed;

use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Catalog\Application\Website\CatalogImagesInterface;
use Yiggle\Hive\Catalog\Domain\Model\AttributeRole;
use Yiggle\Hive\Shop\Application\Price\Prices;
use Yiggle\Hive\Shop\Application\Website\Offer;

/**
 * One item as Google's product data specification names it.
 *
 * @internal
 */
final readonly class FeedItemFields
{
    /**
     * The most Google takes.
     */
    private const int TITLE = 150;

    private const int DESCRIPTION = 5000;

    public function __construct(
        private CatalogImagesInterface $images,
        private Prices $prices,
    ) {
    }

    /**
     * @param string $page address of the product
     *
     * @return array<string, string>
     */
    public function of(ProductView $product, ProductView $item, Offer $offer, string $page, string $site): array
    {
        $barcode = $item->withRole(AttributeRole::Barcode)->text;

        return [
            'id' => mb_substr($item->sku() ?? $item->itemId(), 0, 50),
            'title' => mb_substr($product->name() . ($item->isVariant() ? ' ' . $item->variantLabel() : ''), 0, self::TITLE),
            'description' => self::plain($item->description()->value->text ?? '') ?: $product->name(),
            'link' => $page . ($item->isVariant() ? '?variant=' . rawurlencode($item->itemId()) : ''),
            'image_link' => $this->image($item->imageIds()[0] ?? $product->imageIds()[0] ?? null, $item->locale, $site),
            'availability' => $item->isAvailable() ? 'in_stock' : 'out_of_stock',
            'price' => $this->amount($offer->before->minor ?? $offer->price->minor),
            'sale_price' => $offer->before === null ? '' : $this->amount($offer->price->minor),
            'condition' => 'new',
            'brand' => $item->withRole(AttributeRole::Brand)->text,
            'gtin' => $barcode,
            'identifier_exists' => $barcode === '' ? 'no' : '',
            'item_group_id' => $item->isVariant() ? $product->id() : '',
        ];
    }

    private function image(?int $id, string $locale, string $site): string
    {
        $image = $id === null ? '' : (string) $this->images->picture($id, $locale);

        return str_starts_with($image, '/') ? $site . $image : $image;
    }

    private function amount(int $minor): string
    {
        return $this->prices->currency->toDecimal($minor) . ' ' . $this->prices->currency->code;
    }

    private static function plain(string $text): string
    {
        $text = html_entity_decode(strip_tags(str_replace('<', ' <', $text)), \ENT_QUOTES | \ENT_HTML5);

        return mb_substr(trim((string) preg_replace('/\s+/u', ' ', $text)), 0, self::DESCRIPTION);
    }
}
