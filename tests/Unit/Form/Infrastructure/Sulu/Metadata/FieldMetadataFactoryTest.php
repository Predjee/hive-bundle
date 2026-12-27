<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Form\Infrastructure\Sulu\Metadata;

use PHPUnit\Framework\TestCase;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FieldMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FormMetadata;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\Translation\IdentityTranslator;
use Yiggle\Hive\Form\Application\Condition\ConditionFieldTypes;
use Yiggle\Hive\Form\Application\FieldType\FieldTypeRegistry;
use Yiggle\Hive\Form\Application\Pricing\NoPaymentProfile;
use Yiggle\Hive\Form\Domain\FieldType\AdminFieldTypeInterface;
use Yiggle\Hive\Form\Domain\FieldType\AsFieldType;
use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Form\Domain\FieldType\FieldTypeHandlerInterface;
use Yiggle\Hive\Form\Infrastructure\Sulu\Metadata\ConditionFieldMetadataFactory;
use Yiggle\Hive\Form\Infrastructure\Sulu\Metadata\FieldMetadataFactory;
use Yiggle\Hive\Form\Infrastructure\Sulu\Metadata\HandlerSettingsMetadata;
use Yiggle\Hive\Submission\UserInterface\FieldType\Handler\CheckboxWithPriceFieldTypeHandler;

final class FieldMetadataFactoryTest extends TestCase
{
    private const string KEY = 'ticket';

    public function testSettingsOfAPartTheFieldTypeHasAreShown(): void
    {
        $items = $this->items($this->handler(), withPricePart: true);

        self::assertContains('label', $items);
        self::assertContains('deposit', $items, 'A setting the price part needs is shown where the type is priced.');
    }

    public function testSettingsOfAPartTheFieldTypeLacksAreLeftOut(): void
    {
        $items = $this->items($this->handler(), withPricePart: false);

        self::assertContains('label', $items);
        self::assertNotContains('deposit', $items);
    }

    public function testThePriceInputsOfABundledTypeFollowItsPricePart(): void
    {
        $handler = new CheckboxWithPriceFieldTypeHandler();

        $priced = $this->items($handler, withPricePart: true, key: CoreFieldType::CHECKBOX_WITH_PRICE);
        $unpriced = $this->items($handler, withPricePart: false, key: CoreFieldType::CHECKBOX_WITH_PRICE);

        self::assertSame(['price', 'showPrice', 'receiptLabel'], array_values(array_diff($priced, $unpriced)));
    }

    public function testANewQuestionShowsItsPriceAndIsInTheMails(): void
    {
        $form = $this->form(new CheckboxWithPriceFieldTypeHandler(), withPricePart: true, key: CoreFieldType::CHECKBOX_WITH_PRICE);
        $defaults = [];
        foreach ($form->getItems() as $item) {
            self::assertInstanceOf(FieldMetadata::class, $item);
            foreach ($item->getOptions() as $option) {
                if ($option->getName() === 'default_value') {
                    $defaults[$item->getName()] = $option->getValue();
                }
            }
        }

        self::assertEquals([
            'includeInAdminMail' => true,
            'includeInCustomerMail' => true,
            'showPrice' => true,
        ], array_filter($defaults, static fn (mixed $value): bool => $value === true), 'A switch takes only a boolean.');
    }

    /**
     * @return list<string>
     */
    private function items(FieldTypeHandlerInterface $handler, bool $withPricePart, string $key = self::KEY): array
    {
        return array_map(strval(...), array_keys($this->form($handler, $withPricePart, $key)->getItems()));
    }

    private function form(FieldTypeHandlerInterface $handler, bool $withPricePart, string $key): FormMetadata
    {
        $parts = $withPricePart ? [
            AsFieldType::partId(CoreFieldType::PRICE_PART, $key) => static fn (): object => new \stdClass(),
        ] : [];
        $registry = new FieldTypeRegistry(new ServiceLocator([
            $key => static fn (): FieldTypeHandlerInterface => $handler,
        ]), new ServiceLocator($parts));
        $translator = new IdentityTranslator();
        $factory = new FieldMetadataFactory($registry, $translator, new ConditionFieldMetadataFactory(new ConditionFieldTypes($registry), $translator), new HandlerSettingsMetadata($translator, new NoPaymentProfile()));

        return $factory->createFromHandler($key, $handler, 'en');
    }

    private function handler(): FieldTypeHandlerInterface
    {
        $handler = $this->createStub(FieldTypeHandlerInterface::class);
        $handler->method('takesAnswers')->willReturn(true);
        $handler->method('getSuluProperties')->willReturn([
            [
                'name' => 'deposit',
                'type' => 'text_line',
                AdminFieldTypeInterface::PART => CoreFieldType::PRICE_PART,
            ],
        ]);

        return $handler;
    }
}
