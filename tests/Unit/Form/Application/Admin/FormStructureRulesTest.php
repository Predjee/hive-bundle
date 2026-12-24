<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Form\Application\Admin;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\Translation\IdentityTranslator;
use Yiggle\Hive\Form\Application\Admin\FormStructureRules;
use Yiggle\Hive\Form\Application\Admin\Structure\FieldCapabilityRules;
use Yiggle\Hive\Form\Application\Admin\Structure\FormKindRules;
use Yiggle\Hive\Form\Application\FieldType\FieldTypeRegistry;
use Yiggle\Hive\Form\Application\Kind\FormKindRegistry;
use Yiggle\Hive\Form\Application\Validation\InvalidFormDefinition;
use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Form\Domain\Model\StepField;
use Yiggle\Hive\Submission\UserInterface\FieldType\Handler\ChoiceWithPriceFieldTypeHandler;
use Yiggle\Hive\Submission\UserInterface\FieldType\Handler\CountryFieldTypeHandler;
use Yiggle\Hive\Submission\UserInterface\FieldType\Handler\TextFieldTypeHandler;
use Yiggle\Hive\Tests\Fixtures\Extension\WorkshopFormKind;

final class FormStructureRulesTest extends TestCase
{
    /**
     * @return iterable<string, array{string, array<string, mixed>, bool}>
     */
    public static function fields(): iterable
    {
        yield 'billing country on a country field' => [CoreFieldType::COUNTRY, [
            'role' => 'billing_country',
        ], true];
        yield 'first name on a country field' => [CoreFieldType::COUNTRY, [
            'role' => 'first_name',
        ], false];
        yield 'tax number on a text field' => [CoreFieldType::TEXT, [
            'role' => 'tax_id',
        ], true];
        yield 'an option source on a choice with price' => [CoreFieldType::CHOICE_WITH_PRICE, [
            'optionSource' => 'workshops',
        ], true];
        yield 'an option source on a text field' => [CoreFieldType::TEXT, [
            'optionSource' => 'workshops',
        ], false];
    }

    /**
     * @param array<string, mixed> $config
     */
    #[DataProvider('fields')]
    public function testOnlyATypeThatOffersItStoresTheRoleOrSource(string $type, array $config, bool $allowed): void
    {
        $field = new Field();
        $field->changeType($type);
        $field->configure($config);
        $step = new Step('details');
        $step->addStepField(new StepField($step, $field));
        $form = new Form('form');
        $form->formSteps()->add($step);

        if (! $allowed) {
            $this->expectException(InvalidFormDefinition::class);
        }

        $this->rules()->assertFieldCapabilities($form);

        $this->addToAssertionCount(1);
    }

    public function testAKindAllowsOnlyItsFieldTypesAlsoInRowsAndKeepsItsRequiredSteps(): void
    {
        $rules = $this->rules();
        $rules->assertKindRules($this->workshop(['email'], kindStep: true));
        $this->addToAssertionCount(1);

        foreach ([
            'a field of another type' => $this->workshop(['file_upload'], kindStep: true),
            'a row of another type' => $this->workshop(['text'], kindStep: true, rowType: 'file_upload'),
            'without its required step' => $this->workshop(['email'], kindStep: false),
        ] as $case => $form) {
            try {
                $rules->assertKindRules($form);
                self::fail(\sprintf('%s was accepted.', $case));
            } catch (InvalidFormDefinition) {
                $this->addToAssertionCount(1);
            }
        }
    }

    /**
     * @param list<string> $types
     */
    private function workshop(array $types, bool $kindStep, ?string $rowType = null): Form
    {
        $step = new Step('participant', $kindStep ? WorkshopFormKind::REQUIRED_STEP : null);
        foreach ($types as $type) {
            $field = new Field();
            $field->changeType($type);
            $field->configure($rowType === null ? [] : [
                'rowFields' => [[
                    'name' => 'row',
                    'type' => $rowType,
                ]],
            ]);
            $step->addStepField(new StepField($step, $field));
        }
        $form = new Form('form', WorkshopFormKind::KEY);
        $form->formSteps()->add($step);

        return $form;
    }

    private function rules(): FormStructureRules
    {
        $translator = new IdentityTranslator();

        return new FormStructureRules(new FieldCapabilityRules(new FieldTypeRegistry(new ServiceLocator([
            CoreFieldType::COUNTRY => static fn (): CountryFieldTypeHandler => new CountryFieldTypeHandler($translator),
            CoreFieldType::TEXT => static fn (): TextFieldTypeHandler => new TextFieldTypeHandler(),
            CoreFieldType::CHOICE_WITH_PRICE => static fn (): ChoiceWithPriceFieldTypeHandler => new ChoiceWithPriceFieldTypeHandler($translator),
        ]))), new FormKindRules(new FormKindRegistry(new ServiceLocator([
            WorkshopFormKind::KEY => static fn (): WorkshopFormKind => new WorkshopFormKind(),
        ]))));
    }
}
