<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Checkout;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Catalog\Application\Website\ProductCollectionsInterface;
use Yiggle\Hive\Form\Application\OptionSource\AsOptionSource;
use Yiggle\Hive\Form\Application\OptionSource\KnownChoicesInterface;
use Yiggle\Hive\Form\Application\OptionSource\OptionRequest;
use Yiggle\Hive\Form\Application\OptionSource\SourceOption;
use Yiggle\Hive\Shop\Application\Cart\CurrentCartInterface;
use Yiggle\Hive\Shop\Application\Form\ProductLists;
use Yiggle\Hive\Shop\Domain\Model\CartLine;
use Yiggle\Hive\Shop\Domain\Repository\CartRepositoryInterface;

/**
 * The categories and product types of what is in the visitor's cart, so a checkout asks for a licence plate only with
 * car parts.
 *
 * @internal
 */
#[AsOptionSource(self::KEY)]
final readonly class CartContents implements KnownChoicesInterface
{
    public const string KEY = 'shop_cart';

    public const string LIST = 'products';

    /**
     * What a field that looks at it stores.
     */
    public const string SOURCE = self::KEY . ':' . self::LIST;

    public function __construct(
        private CurrentCartInterface $current,
        private CartRepositoryInterface $carts,
        private ProductCollectionsInterface $collections,
        private ProductLists $lists,
        private TranslatorInterface $translator,
    ) {
    }

    #[\Override]
    public function lists(string $locale): array
    {
        return [
            self::LIST => $this->translator->trans('yiggle_hive.shop.checkout.cart_contents', [], 'admin', $locale),
        ];
    }

    #[\Override]
    public function options(string $list, OptionRequest $request): array
    {
        $options = [];
        foreach ($list === self::LIST ? $this->lists->names($request->locale, 'yiggle_hive.shop.checkout.cart.') : [] as $key => $name) {
            $options[] = new SourceOption($key, mb_strcut($name, 0, SourceOption::MAX_LENGTH));
        }

        return $options;
    }

    #[\Override]
    public function known(string $list, OptionRequest $request): array
    {
        $token = $this->current->token();
        $lines = $token === null ? [] : $this->carts->find($token)?->getLines() ?? [];

        return $this->collections->containing(array_values(array_unique(array_map(static fn (CartLine $line): string => $line->getProductId(), $lines))));
    }

    #[\Override]
    public function pricesIncludeTax(): ?bool
    {
        return null;
    }
}
