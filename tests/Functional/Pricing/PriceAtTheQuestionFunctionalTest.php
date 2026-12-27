<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Pricing;

use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Form\Domain\Model\StepField;
use Yiggle\Hive\Payment\Domain\Model\FormPaymentSettings;
use Yiggle\Hive\Payment\Domain\Model\PaymentMode;
use Yiggle\Hive\Payment\Domain\Model\PaymentSettings;
use Yiggle\Hive\Payment\Infrastructure\Fake\FakePaymentProvider;
use Yiggle\Hive\Tests\Functional\FunctionalTestCase;

final class PriceAtTheQuestionFunctionalTest extends FunctionalTestCase
{
    private const array OPTIONS = [[
        'label' => 'Morning',
        'value' => 'morning',
        'price' => '45.00',
    ], [
        'label' => 'Just looking',
        'value' => 'looking',
        'price' => '0',
    ]];

    public function testAPriceIsShownWhereItIsChosen(): void
    {
        $text = $this->shown([
            'when' => [CoreFieldType::CHOICE_WITH_PRICE, [
                'presentation' => 'radio',
                'options' => self::OPTIONS,
            ]],
            'list' => [CoreFieldType::CHOICE_WITH_PRICE, [
                'options' => self::OPTIONS,
            ]],
            'jug' => [CoreFieldType::QUANTITY_WITH_PRICE, [
                'price' => '18.50',
            ]],
            'medal' => [CoreFieldType::CHECKBOX_WITH_PRICE, [
                'price' => '3',
            ]],
            'guests' => [CoreFieldType::REPEATABLE_GROUP, [
                'rowFields' => [[
                    'type' => CoreFieldType::CHECKBOX_WITH_PRICE,
                    'name' => 'lunch',
                    'label' => 'lunch',
                    'price' => '9.95',
                    'showPrice' => true,
                ]],
            ]],
        ], true);

        self::assertSame(2, substr_count($text, 'Morning – €45.00'), 'In the list and as a choice to tick.');
        self::assertStringNotContainsString('Just looking –', $text);
        self::assertStringContainsString('jug – €18.50 each', $text);
        self::assertStringContainsString('medal – €3.00', $text);
        self::assertStringContainsString('lunch – €9.95', $text);
    }

    public function testAQuestionThatDoesNotSayItKeepsItsLabel(): void
    {
        self::assertStringNotContainsString('medal –', $this->shown([
            'medal' => [CoreFieldType::CHECKBOX_WITH_PRICE, [
                'price' => '3',
            ]],
        ], null));
    }

    /**
     * @param array<string, array{string, array<string, mixed>}> $questions
     */
    private function shown(array $questions, ?bool $showPrice): string
    {
        $this->client->disableReboot();
        $form = new Form('priced');
        $form->rename('Priced');
        $this->em->persist(new FormPaymentSettings($form, new PaymentSettings(paymentMode: PaymentMode::Online, paymentProvider: FakePaymentProvider::ALIAS)));
        $step = new Step('only')->retitle('Only');
        $form->formSteps()->add($step);
        foreach (array_keys($questions) as $position => $name) {
            [$type, $config] = $questions[$name];
            $field = new Field($name . '-field');
            $field->rename($name);
            $field->relabel($name);
            $field->changeType($type);
            $field->configure($config + ($showPrice === null ? [] : [
                'showPrice' => $showPrice,
            ]));
            $this->em->persist($field);
            $question = new StepField($step, $field);
            $question->placeAt($position);
            $step->addStepField($question);
        }
        $this->em->persist($form);
        $this->em->flush();
        $this->client->request('GET', '/_hive/form/priced');
        self::assertResponseIsSuccessful();

        return html_entity_decode(strip_tags((string) $this->client->getResponse()->getContent()));
    }
}
