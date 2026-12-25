<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Catalog;

use Symfony\Component\HttpFoundation\RequestStack;
use Yiggle\Hive\Catalog\Application\AttributeType\AttributeTypeRegistry;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\AttributeRole;
use Yiggle\Hive\Catalog\Domain\Repository\AttributeRepositoryInterface;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Metadata\PropertyValuesProvider;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Metadata\RoleValuesProvider;

/**
 * A product type's picture is chosen among the properties that hold pictures only.
 */
final class RoleChoicesFunctionalTest extends CatalogFunctionalTestCase
{
    public function testThePictureOffersOnlyPropertiesThatHoldPictures(): void
    {
        $pictures = $this->dispatch($this->createAttribute([
            'label' => 'Pictures',
            'type' => 'media',
        ]));
        self::assertInstanceOf(Attribute::class, $pictures);
        $this->dispatch($this->createAttribute([
            'label' => 'Material',
            'type' => 'text',
        ]));
        $provider = new RoleValuesProvider(new PropertyValuesProvider(
            $this->service(AttributeRepositoryInterface::class),
            $this->service(AttributeTypeRegistry::class),
            new RequestStack(),
            'en',
        ), AttributeRole::Image);

        self::assertSame([$pictures->getId()], array_column($provider->getValues(), 'name'));
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $id
     *
     * @return T
     */
    private function service(string $id): object
    {
        $service = self::getContainer()->get($id);
        self::assertInstanceOf($id, $service);

        return $service;
    }
}
