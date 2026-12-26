<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Submission;

use Yiggle\Hive\Form\Domain\Condition\ConditionSet;
use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Form\Domain\Model\StepField;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Tests\Functional\FunctionalTestCase;

/**
 * Two rooms and a floor: the site works out the surface, whatever the browser says.
 */
final class CalculationFunctionalTest extends FunctionalTestCase
{
    private const string FORM = '/_hive/form/floor';

    public function testTheSiteWorksItOutPerRowAndForAllRows(): void
    {
        $this->client->disableReboot();
        $this->floor();
        $crawler = $this->client->request('GET', self::FORM);
        self::assertSelectorExists('output[name="hive_flow[measure][total]"][data-controller~="yiggle--hive-bundle--calculation"]');
        self::assertSelectorExists('[data-hive-condition-name="advice"][hidden]');

        $values = $crawler->filter('button[name$="[next]"]')->form()->getPhpValues();
        $values['hive_flow']['measure'] = [
            'rooms' => [
                [
                    'width' => '2,5',
                    'length' => '4',
                    'surface' => '1',
                ], [
                    'width' => '3',
                    'length' => '2',
                ],
            ],
            'total' => '1',
            'advice' => 'call me',
        ];
        $values['hive_flow']['navigator']['next'] = '';
        $this->client->request('POST', self::FORM, $values);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('output[name="hive_flow[order][packs]"]', '7 packs');

        $this->client->submitForm('hive_flow[navigator][finish]');
        $submission = $this->em->getRepository(Submission::class)->findAll()[0];
        $data = $submission->getData();
        self::assertEqualsWithDelta(16.0, $data['measure']['total'], 0.0001);
        self::assertEqualsWithDelta(10.0, $data['measure']['rooms'][0]['surface'], 0.0001);
        self::assertEqualsWithDelta(6.0, $data['measure']['rooms'][1]['surface'], 0.0001);
        self::assertSame('call me', $data['measure']['advice'], 'A rule may look at the result.');
        self::assertEqualsWithDelta(7.0, $data['order']['packs'], 0.0001);
    }

    private function floor(): void
    {
        $form = new Form('floor');
        $form->rename('Floor');
        $measure = $this->step($form, 'measure', 0);
        $this->field($measure, 'rooms', CoreFieldType::REPEATABLE_GROUP, 0, [
            'rowFields' => [
                [
                    'type' => CoreFieldType::NUMBER,
                    'name' => 'width',
                    'label' => 'Width',
                ], [
                    'type' => CoreFieldType::NUMBER,
                    'name' => 'length',
                    'label' => 'Length',
                ], [
                    'type' => CoreFieldType::CALCULATION,
                    'name' => 'surface',
                    'label' => 'Surface',
                    'formula' => '{width} * {length}',
                    'unit' => 'm²',
                ],
            ],
        ]);
        $this->field($measure, 'total', CoreFieldType::CALCULATION, 1, [
            'formula' => '{rooms.surface}',
            'unit' => 'm²',
        ]);
        $this->field($measure, 'advice', CoreFieldType::TEXT, 2)->showWhen(ConditionSet::fromArray([
            'match' => 'all',
            'rules' => [
                [
                    'field' => [
                        'step' => 'measure',
                        'name' => 'total',
                    ],
                    'operator' => 'greater_than',
                    'value' => 15,
                ],
            ],
        ]));
        $this->field($this->step($form, 'order', 1), 'packs', CoreFieldType::CALCULATION, 0, [
            'formula' => 'up({total} / 2,5)',
            'unit' => 'packs',
            'decimals' => 0,
        ]);
        $this->em->persist($form);
        $this->em->flush();
    }

    private function step(Form $form, string $uuid, int $position): Step
    {
        $step = new Step($uuid);
        $step->retitle($uuid);
        $step->placeAt($position);
        $form->formSteps()->add($step);

        return $step;
    }

    /**
     * @param array<string, mixed> $config
     */
    private function field(Step $step, string $name, string $type, int $position, array $config = []): StepField
    {
        $field = new Field($step->getUuid() . '-' . $name);
        $field->rename($name);
        $field->relabel($name);
        $field->changeType($type);
        $field->configure($config);
        $link = new StepField($step, $field);
        $link->placeAt($position);
        $step->addStepField($link);
        $this->em->persist($field);

        return $link;
    }
}
