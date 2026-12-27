<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shop;

use Yiggle\Hive\Catalog\Application\Admin\Input\ProductTypeInput;
use Yiggle\Hive\Catalog\Application\Admin\Input\ProductTypeRolesInput;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductTypeMessage;
use Yiggle\Hive\Catalog\Application\Product\ProductChange;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\AttributeRole;
use Yiggle\Hive\Catalog\Domain\Model\Labels;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;
use Yiggle\Hive\Shop\Domain\DeliveryRate;
use Yiggle\Hive\Shop\Domain\DeliveryWay;
use Yiggle\Hive\Shop\Domain\Model\DeliveryMethod;

/**
 * A pan of 1,2 kg: one goes for 5 euro, two for 7, and a dozen not at all.
 */
final class DeliveryWeightFunctionalTest extends ShopFunctionalTestCase
{
    use OrdersThroughTheCheckout;

    public function testWhatIsHeavierCostsMoreAndWhatIsTooHeavyIsNotSent(): void
    {
        $pan = $this->pan();
        $method = new DeliveryMethod(Labels::of([
            'en' => 'Home delivery',
        ]), DeliveryWay::Send, 'EUR');
        $method->charge([new DeliveryRate([], 700, maxGrams: 10_000), new DeliveryRate([], 500, maxGrams: 2000)], 'EUR');
        $this->em->persist($method);
        $this->em->flush();
        $this->checkout();

        self::assertSame(['Home delivery – €5.00'], $this->offeredFor($pan, 1));
        self::assertSame(['Home delivery – €7.00'], $this->offeredFor($pan, 1), 'Two now, so 2.4 kg.');
        self::assertSame([], $this->offeredFor($pan, 10));
    }

    /**
     * @return list<string>
     */
    private function offeredFor(string $pan, int $more): array
    {
        $this->client->request('POST', '/_hive/en/cart/add', [
            'product' => $pan,
            'item' => $pan,
            'units' => (string) $more,
        ]);
        $this->client->followRedirect();
        $this->toCheckout();
        if ($this->client->getCrawler()->filter('[name$="[first_name]"]')->count() > 0) {
            $this->customer();
        }

        return $this->offered();
    }

    private function pan(): string
    {
        $weight = $this->dispatch($this->createAttribute([
            'label' => 'Parcel',
            'type' => 'measurement',
            'settings' => [
                'family' => 'weight',
                'unit' => 'g',
            ],
        ], 'en'));
        self::assertInstanceOf(Attribute::class, $weight);
        $type = $this->dispatch(new CreateProductTypeMessage($this->input(ProductTypeInput::class, [
            'label' => 'Pan',
            'attributes' => [[
                'attribute' => $weight->getId(),
            ]],
        ]), 'en', ProductTypeRolesInput::with(AttributeRole::Weight, $weight->getId())));
        self::assertInstanceOf(ProductType::class, $type);
        $pan = $this->dispatch(new CreateProductMessage($type->getId(), ProductChange::of([
            'sku' => 'PAN',
            'values' => [
                'name' => 'Cast iron pan',
                'parcel' => '1200',
            ],
        ], 'en')));
        self::assertInstanceOf(Product::class, $pan);
        $this->price($pan->getId(), 4900);

        return $pan->getId();
    }
}
