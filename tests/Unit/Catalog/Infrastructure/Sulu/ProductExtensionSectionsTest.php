<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Catalog\Infrastructure\Sulu;

use PHPUnit\Framework\TestCase;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\ExpressionFormMetadataVisitor;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FieldMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FormMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\OptionMetadata;
use Sulu\Bundle\AdminBundle\Metadata\MetadataProviderInterface;
use Symfony\Component\ExpressionLanguage\ExpressionLanguage;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Product\ProductExtensionSections;
use Yiggle\Hive\Tests\Support\Catalog\TestItemFields;
use Yiggle\Hive\Tests\Support\Catalog\TestProductTab;

final class ProductExtensionSectionsTest extends TestCase
{
    public function testChoicesFromAServiceAreWorkedOutOnceAlsoInsideTheProductsPage(): void
    {
        $visitor = new ExpressionFormMetadataVisitor(new ExpressionLanguage());
        $forms = self::createStub(MetadataProviderInterface::class);
        $forms->method('getMetadata')->willReturnCallback(static function (string $key, string $locale) use ($visitor): FormMetadata {
            $form = self::formWithChoices();
            $visitor->visitFormMetadata($form, $locale);

            return $form;
        });
        $sections = new ProductExtensionSections($forms, self::createStub(TranslatorInterface::class), [new TestProductTab()], [new TestItemFields()]);

        $page = new FormMetadata();
        foreach ([...$sections->sections('en'), ...$sections->itemFields('en')] as $item) {
            $page->addItem($item);
        }
        $visitor->visitFormMetadata($page, 'en');

        $field = $page->getItems()['choice'] ?? null;
        self::assertInstanceOf(FieldMetadata::class, $field);
        self::assertSame(['first'], $field->getOptions()['values']->getValue());
    }

    private static function formWithChoices(): FormMetadata
    {
        $choices = new OptionMetadata();
        $choices->setName('values');
        $choices->setType(OptionMetadata::TYPE_EXPRESSION);
        $choices->setValue('["first"]');
        $field = new FieldMetadata('choice');
        $field->addOption($choices);
        $form = new FormMetadata();
        $form->addItem($field);

        return $form;
    }
}
