<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Submission;

use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Form\Domain\Model\StepField;
use Yiggle\Hive\Tests\Functional\FunctionalTestCase;

/**
 * The overview beside a form says what is filled in, no more.
 */
final class StartOverFunctionalTest extends FunctionalTestCase
{
    public function testStartingOverEmptiesTheOverview(): void
    {
        $this->client->disableReboot();
        $this->persistForm();
        $crawler = $this->client->request('GET', '/_hive/form/walk');
        $values = $crawler->filter('button[name$="[next]"]')->form()->getPhpValues();
        $values['hive_flow']['who']['walkers'] = [[
            'distance' => '5km',
        ], [
            'distance' => '10km',
        ]];
        $crawler = $this->client->request('POST', '/_hive/form/walk', $values);
        $overview = $crawler->filter('.hive-aside')->text('');
        self::assertStringContainsString('Walker 1', $overview);
        self::assertStringContainsString('Walker 2', $overview);
        self::assertStringContainsString('€13.50', $overview);

        $crawler = $this->client->submit($crawler->filter('button[name$="[reset]"]')->form());
        self::assertResponseIsSuccessful();
        self::assertStringNotContainsString('€13.50', $crawler->filter('.hive-aside')->text(''));
        self::assertStringNotContainsString('Walker', $crawler->filter('.hive-aside')->text(''));
    }

    private function persistForm(): void
    {
        $form = new Form('walk');
        $form->rename('Walk');
        foreach ([
            'who' => ['walkers', 'repeatable_group', [
                'rowLabel' => 'Walker',
                'rowFields' => [[
                    'type' => 'choice_with_price',
                    'name' => 'distance',
                    'label' => 'Distance',
                    'options' => [[
                        'label' => '5 km',
                        'value' => '5km',
                        'price' => '6.00',
                    ], [
                        'label' => '10 km',
                        'value' => '10km',
                        'price' => '7.50',
                    ]],
                ]],
            ]],
            'you' => ['name', 'text', []],
        ] as $id => [$name, $type, $config]) {
            $step = new Step($id);
            $step->retitle($id);
            $form->formSteps()->add($step);
            $field = new Field($name);
            $field->rename($name);
            $field->relabel($name);
            $field->changeType($type);
            $field->configure($config);
            $step->addStepField(new StepField($step, $field));
        }
        $this->em->persist($form);
        $this->em->flush();
    }
}
