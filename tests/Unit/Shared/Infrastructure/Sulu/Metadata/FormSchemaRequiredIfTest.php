<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared\Infrastructure\Sulu\Metadata;

use PHPUnit\Framework\TestCase;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FieldMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FormMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\OptionMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\SchemaMetadataProvider;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\SectionMetadata;
use Sulu\Bundle\AdminBundle\Metadata\SchemaMetadata\PropertyMetadataMapperRegistry;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Yiggle\Hive\Shared\Application\Admin\Settings\RequiredIf;
use Yiggle\Hive\Shared\Infrastructure\Sulu\Metadata\FormSchema;

final class FormSchemaRequiredIfTest extends TestCase
{
    public function testAFieldIsRequiredOnlyWhileItsConditionHolds(): void
    {
        $choice = new FieldMetadata('operation');
        $choice->setType('single_select');
        $choice->setRequired(true);
        $property = new FieldMetadata('set_value_property');
        $property->setType('single_select');
        $property->setRequired(true);
        $rule = new OptionMetadata();
        $rule->setName(RequiredIf::OPTION);
        $rule->setValue('operation=set_value');
        $property->addOption($rule);
        $section = new SectionMetadata('set_value');
        $section->addItem($property);
        $form = new FormMetadata();
        $form->addItem($choice);
        $form->addItem($section);

        new FormSchema(new SchemaMetadataProvider(new PropertyMetadataMapperRegistry(new ServiceLocator([]))))->apply($form);
        $schema = $form->getSchema()->toJsonSchema();

        self::assertSame(['operation'], $schema['allOf'][0]['required']);
        self::assertSame([
            'const' => 'set_value',
        ], $schema['allOf'][1]['if']['properties']['operation']);
        self::assertSame(['set_value_property'], $schema['allOf'][1]['then']['required']);
    }
}
