<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Catalog;

use Yiggle\Hive\Catalog\Application\Admin\Message\CreateAttributeGroupMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateAttributeMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductTypeMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\ModifyAttributeMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\RemoveAttributeGroupMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\RemoveAttributeMessage;
use Yiggle\Hive\Catalog\Application\AttributeType\AttributeTypeRegistry;
use Yiggle\Hive\Catalog\Application\Measurement\MeasurementRegistry;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\AttributeGroup;
use Yiggle\Hive\Catalog\Domain\Model\AttributeMode;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;
use Yiggle\Hive\Catalog\Domain\Model\ProductTypeAttribute;

final class CatalogSetupMessagesFunctionalTest extends CatalogFunctionalTestCase
{
    public function testTheShippedTypesAndFamiliesAreRegistered(): void
    {
        $types = self::getContainer()->get(AttributeTypeRegistry::class);
        self::assertInstanceOf(AttributeTypeRegistry::class, $types);
        $families = self::getContainer()->get(MeasurementRegistry::class);
        self::assertInstanceOf(MeasurementRegistry::class, $families);

        self::assertCount(15, $types->all());
        self::assertSame(['length', 'volume', 'weight'], $this->sorted(array_keys($families->all())));
    }

    public function testAnAdministratorSetsUpAProductType(): void
    {
        $specifications = $this->dispatch(new CreateAttributeGroupMessage([
            'label' => 'Specifications',
        ], 'en'));
        self::assertInstanceOf(AttributeGroup::class, $specifications);
        $colour = $this->property([
            'label' => 'Colour',
            'type' => 'choice',
            'group' => $specifications->getId(),
            'filterable' => true,
            'choices' => [[
                'label' => 'Red',
            ], [
                'label' => 'Blue',
            ]],
        ]);
        $description = $this->property([
            'label' => 'Description',
            'type' => 'rich_text',
            'translatable' => true,
        ]);

        $type = $this->dispatch(new CreateProductTypeMessage([
            'label' => 'T-shirt',
            'attributes' => [[
                'attribute' => $description->getId(),
                'mode' => 'shared',
            ], [
                'attribute' => $colour->getId(),
                'mode' => 'per_variant',
                'required' => true,
            ]],
            'axes' => [$colour->getId()],
        ], 'en'));
        $this->em->clear();

        $type = $this->em->find(ProductType::class, $this->idOf($type));
        self::assertInstanceOf(ProductType::class, $type);
        self::assertSame('t_shirt', $type->getCode()->value);
        self::assertSame(['name', 'description', 'colour'], array_map(static fn (ProductTypeAttribute $link): string => $link->getAttribute()->getCode()->value, $type->getAttributes()));
        self::assertSame(AttributeMode::PerVariant, $type->getAxes()[0]->getMode());
        self::assertSame(['red', 'blue'], array_map(static fn ($choice): string => $choice->getCode(), $type->getAxes()[0]->getAttribute()->getChoices()));
        self::assertSame('Specifications', $type->getAxes()[0]->getAttribute()->getGroup()->getLabels()->in('en'));
    }

    public function testATranslatorAddsTheDutchLabelsWithoutLosingTheEnglish(): void
    {
        $colour = $this->property([
            'label' => 'Colour',
            'type' => 'choice',
            'choices' => [[
                'label' => 'Red',
            ]],
        ]);

        $this->dispatch(new ModifyAttributeMessage($colour->getId(), [
            'label' => 'Kleur',
            'choices' => [[
                'code' => 'red',
                'label' => 'Rood',
            ]],
        ], 'nl'));
        $this->em->clear();

        $colour = $this->em->find(Attribute::class, $colour->getId());
        self::assertInstanceOf(Attribute::class, $colour);
        self::assertSame([
            'en' => 'Colour',
            'nl' => 'Kleur',
        ], $colour->getLabels()->all());
        self::assertSame([
            'en' => 'Red',
            'nl' => 'Rood',
        ], $colour->getChoices()[0]->getLabels()->all());
    }

    public function testAPropertyInUseAndATabWithPropertiesStay(): void
    {
        $tab = $this->dispatch(new CreateAttributeGroupMessage([
            'label' => 'Care',
        ], 'en'));
        self::assertInstanceOf(AttributeGroup::class, $tab);
        $washing = $this->property([
            'label' => 'Washing',
            'type' => 'text',
            'group' => $tab->getId(),
        ]);
        $this->dispatch(new CreateProductTypeMessage([
            'label' => 'Sock',
            'attributes' => [[
                'attribute' => $washing->getId(),
            ]],
        ], 'en'));

        $this->assertRefused(new RemoveAttributeMessage($washing->getId()), 'property_in_use');
        $this->assertRefused(new RemoveAttributeGroupMessage($tab->getId()), 'tab_in_use');
    }

    public function testATextCannotBeAVariantAxis(): void
    {
        $material = $this->property([
            'label' => 'Material',
            'type' => 'text',
        ]);

        $this->assertRefused(new CreateProductTypeMessage([
            'label' => 'Bag',
            'attributes' => [[
                'attribute' => $material->getId(),
                'mode' => 'per_variant',
            ]],
            'axes' => [$material->getId()],
        ], 'en'), 'cannot_be_axis');
    }

    /**
     * @param array<string, mixed> $data
     */
    private function property(array $data): Attribute
    {
        $attribute = $this->dispatch(new CreateAttributeMessage($data, 'en'));
        self::assertInstanceOf(Attribute::class, $attribute);

        return $attribute;
    }

    private function idOf(mixed $type): string
    {
        self::assertInstanceOf(ProductType::class, $type);

        return $type->getId();
    }

    /**
     * @param list<string> $keys
     *
     * @return list<string>
     */
    private function sorted(array $keys): array
    {
        sort($keys);

        return $keys;
    }

    private function assertRefused(object $message, string $reason): void
    {
        try {
            $this->dispatch($message);
            self::fail('The change was accepted.');
        } catch (\Throwable $exception) {
            $violation = $exception->getPrevious() instanceof CatalogRuleViolation ? $exception->getPrevious() : $exception;
            self::assertInstanceOf(CatalogRuleViolation::class, $violation, $exception->getMessage());
            self::assertSame('yiggle_hive.catalog.error.' . $reason, $violation->getMessage());
        }
    }
}
