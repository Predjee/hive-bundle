<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Delivery;

use Yiggle\Hive\Form\Application\OptionSource\AsOptionSource;
use Yiggle\Hive\Form\Application\OptionSource\FollowsAnswersInterface;
use Yiggle\Hive\Form\Application\OptionSource\OptionListsInterface;
use Yiggle\Hive\Form\Application\OptionSource\OptionRequest;
use Yiggle\Hive\Form\Application\OptionSource\SourceOption;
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
        private DeliveryOptionTexts $texts,
        private PickupPointChoices $points,
    ) {
    }

    #[\Override]
    public function lists(string $locale): array
    {
        return [
            self::LIST => $this->texts->list($locale),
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

        $options = [];
        foreach ($this->methods->all() as $method) {
            $cost = $method->costTo($country, $goods['minor'] ?? 0, $goods['grams'] ?? 0);
            $option = $this->texts->of($method, $cost ?? 0, $goods['taxCategory'] ?? TaxCategory::Standard, $request->locale);
            array_push($options, ...self::isOffered($method, $goods, $cost) ? $this->offered($method, $option, $request) : [$option->notOffered()]);
        }

        return $options;
    }

    /**
     * A method to a pick-up point is a choice per point; by itself it only keeps its name.
     *
     * @return non-empty-list<SourceOption>
     */
    private function offered(DeliveryMethod $method, SourceOption $option, OptionRequest $request): array
    {
        return $method->getShipping()?->toPickupPoint !== true || $request->answers === null ? [$option] : [$option->notOffered(), ...$this->points->near($method, $option, $request)];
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
}
