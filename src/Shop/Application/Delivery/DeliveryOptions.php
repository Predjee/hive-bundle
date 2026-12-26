<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Delivery;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Application\OptionSource\AsOptionSource;
use Yiggle\Hive\Form\Application\OptionSource\FollowsAnswersInterface;
use Yiggle\Hive\Form\Application\OptionSource\OptionListsInterface;
use Yiggle\Hive\Form\Application\OptionSource\OptionRequest;
use Yiggle\Hive\Form\Application\OptionSource\SourceOption;
use Yiggle\Hive\Shared\Application\Money\MoneyFormatter;
use Yiggle\Hive\Shared\Domain\Tax\SupplyKind;
use Yiggle\Hive\Shared\Domain\Tax\TaxCategory;
use Yiggle\Hive\Shop\Application\Cart\ItemTerms;
use Yiggle\Hive\Shop\Domain\Model\DeliveryMethod;
use Yiggle\Hive\Shop\Domain\Repository\DeliveryMethodRepositoryInterface;

/**
 * The delivery methods as choices in the checkout: those that go to the visitor's country, and none when nothing in the
 * cart has to be sent. Without a visitor every method that is on is offered.
 *
 * @internal
 */
#[AsOptionSource(self::KEY)]
final readonly class DeliveryOptions implements OptionListsInterface, FollowsAnswersInterface
{
    public const string KEY = 'shop_delivery';

    public const string LIST = 'methods';

    /**
     * What a field that offers them stores.
     */
    public const string SOURCE = self::KEY . ':' . self::LIST;

    public function __construct(
        private DeliveryMethodRepositoryInterface $methods,
        private GoodsToSend $goods,
        private DeliveryCountry $country,
        private ItemTerms $terms,
        private MoneyFormatter $money,
        private TranslatorInterface $translator,
    ) {
    }

    #[\Override]
    public function lists(string $locale): array
    {
        return [
            self::LIST => $this->translator->trans('yiggle_hive.shop.delivery.option_list', [], 'admin', $locale),
        ];
    }

    #[\Override]
    public function options(string $list, OptionRequest $request): array
    {
        if ($list !== self::LIST) {
            return [];
        }
        $goods = $request->answers === null ? null : $this->goods->inCart($request->locale);
        $country = $this->countryOf($request);

        return array_map(function (DeliveryMethod $method) use ($goods, $country, $request): SourceOption {
            $cost = $method->costTo($country, $goods['minor'] ?? 0, $goods['grams'] ?? 0);
            $option = $this->option($method, $cost ?? 0, $goods['taxCategory'] ?? TaxCategory::Standard, $request->locale);

            return self::isOffered($method, $goods, $cost) ? $option : $option->notOffered();
        }, $this->methods->all());
    }

    /**
     * @param array{exist: bool, minor: int, grams: int, taxCategory: TaxCategory}|null $goods null without a visitor
     */
    private static function isOffered(DeliveryMethod $method, ?array $goods, ?int $cost): bool
    {
        return $method->isActive() && ($goods === null || ($goods['exist'] && $cost !== null));
    }

    private function countryOf(OptionRequest $request): string
    {
        return $request->form === null || $request->answers === null ? $this->country->own() : $this->country->of($request->form, $request->answers);
    }

    #[\Override]
    public function pricesIncludeTax(): bool
    {
        return $this->terms->pricesIncludeTax();
    }

    private function option(DeliveryMethod $method, int $cost, TaxCategory $goods, string $locale): SourceOption
    {
        $name = mb_strcut($method->getNames()->shownIn($locale), 0, SourceOption::MAX_LENGTH);

        return new SourceOption($method->getId(), $name, $cost, $method->getTaxCategory() ?? $goods, supplyKind: SupplyKind::GoodsSent)
            ->asSurcharge()
            ->withHint($cost === 0 ? $this->translator->trans('yiggle_hive.shop.delivery.free', [], 'yiggle_hive', $locale) : $this->money->format($cost, $method->getCurrency(), $locale));
    }
}
