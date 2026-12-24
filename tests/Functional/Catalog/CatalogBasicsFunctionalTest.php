<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Catalog;

use Yiggle\Hive\Catalog\Application\Admin\Input\ProductTypeInput;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductTypeMessage;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\AttributeGroup;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;

/**
 * A schema made without the release migration, as Sulu's sulu:build makes it, has no tab General and no property name.
 */
final class CatalogBasicsFunctionalTest extends CatalogFunctionalTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->em->createQuery('DELETE FROM ' . Attribute::class)->execute();
        $this->em->createQuery('DELETE FROM ' . AttributeGroup::class)->execute();
        $this->em->clear();
    }

    public function testTheBasicsAreMadeOnFirstUse(): void
    {
        $colour = $this->dispatch($this->createAttribute([
            'label' => 'Colour',
            'type' => 'text',
        ], 'en'));
        self::assertInstanceOf(Attribute::class, $colour);
        self::assertSame(AttributeGroup::GENERAL, $colour->getGroup()->getCode()->value);

        $type = $this->dispatch(new CreateProductTypeMessage($this->input(ProductTypeInput::class, [
            'label' => 'Poster',
        ]), 'en'));
        self::assertInstanceOf(ProductType::class, $type);
        self::assertSame(Attribute::NAME, $type->getAttributes()[0]->getAttribute()->getCode()->value);
        self::assertSame([
            'en' => 'Name',
            'nl' => 'Naam',
        ], $type->getAttributes()[0]->getAttribute()->getLabels()->all());
    }
}
