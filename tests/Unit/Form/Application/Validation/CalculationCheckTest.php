<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Form\Application\Validation;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Form\Application\Validation\CalculationCheck;
use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Form\Domain\Model\StepField;

final class CalculationCheckTest extends TestCase
{
    public function testACalculationUsesQuestionsThatComeBeforeIt(): void
    {
        self::assertSame([], $this->problems('{width} * {rooms.height}'));
        self::assertSame(['The calculation "total" in step "Floor" uses "later", which is no question before it.'], $this->problems('{width} * {later}'));
        self::assertSame(['The calculation "total" in step "Floor" uses "total", which is no question before it.'], $this->problems('{total} + 1'));
        self::assertSame(['The calculation "total" in step "Floor" has no formula that can be worked out.'], $this->problems('{width} *'));
        self::assertSame(['The calculation "total" in step "Floor" has no formula that can be worked out.'], $this->problems(''));
    }

    public function testARowUsesItsOwnQuestionsAndThoseBeforeTheGroup(): void
    {
        self::assertSame([], $this->problems('1', '{width} * {height}'));
        self::assertSame(['The calculation row field "surface" of "rooms" in step "Floor" uses "later", which is no question before it.'], $this->problems('1', '{later}'));
    }

    /**
     * @return list<string>
     */
    private function problems(string $total, string $surface = '{height}'): array
    {
        $form = new Form();
        $step = new Step();
        $step->retitle('Floor');
        $form->formSteps()->add($step);
        $this->field($step, 'width', CoreFieldType::NUMBER);
        $this->field($step, 'rooms', CoreFieldType::REPEATABLE_GROUP, [
            'rowFields' => [
                [
                    'type' => CoreFieldType::NUMBER,
                    'name' => 'height',
                ], [
                    'type' => CoreFieldType::CALCULATION,
                    'name' => 'surface',
                    'formula' => $surface,
                ],
            ],
        ]);
        $this->field($step, 'total', CoreFieldType::CALCULATION, [
            'formula' => $total,
        ]);
        $this->field($step, 'later', CoreFieldType::NUMBER);

        return new CalculationCheck()->problems($form);
    }

    /**
     * @param array<string, mixed> $config
     */
    private function field(Step $step, string $name, string $type, array $config = []): void
    {
        $field = new Field();
        $field->rename($name);
        $field->relabel($name);
        $field->changeType($type);
        $field->configure($config);
        $link = new StepField($step, $field);
        $link->placeAt(\count($step->getStepFields()));
        $step->addStepField($link);
    }
}
