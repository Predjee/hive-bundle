<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Submission;

use Symfony\Component\DomCrawler\Crawler;
use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Form\Domain\Model\StepField;
use Yiggle\Hive\Tests\Functional\FunctionalTestCase;

final class RowsWithoutJavaScriptFunctionalTest extends FunctionalTestCase
{
    public function testAddingAndRemovingARowKeepsWhatWasFilledIn(): void
    {
        $this->client->disableReboot();
        $this->registration();

        $page = $this->client->request('GET', '/test-wizard/rows');
        self::assertSame([''], $this->names($page));

        $page = $this->press($page, 'participants', ['Ada']);
        self::assertResponseIsSuccessful();
        self::assertSame(['Ada', ''], $this->names($page));
        self::assertCount(0, $page->filter('.hive-error'));

        $page = $this->press($page, 'participants', ['Ada', 'Grace']);
        $page = $this->press($page, 'participants:0', ['Ada', 'Grace', 'Linus']);
        self::assertSame(['Grace', 'Linus'], $this->names($page));

        $page = $this->press($page, 'participants:0', ['Grace', 'Linus']);
        $page = $this->press($page, 'participants:0', ['Linus']);
        self::assertSame([''], $this->names($page));
    }

    public function testAButtonForAnUnknownGroupChangesNothing(): void
    {
        $this->client->disableReboot();
        $this->registration();

        $page = $this->press($this->client->request('GET', '/test-wizard/rows'), 'other:7', ['Ada']);

        self::assertResponseIsSuccessful();
        self::assertSame(['Ada'], $this->names($page));
    }

    private function registration(): void
    {
        $hiveForm = new Form('rows');
        $hiveForm->rename('Registration');
        $step = new Step('step-participants');
        $step->retitle('Participants');
        $hiveForm->formSteps()->add($step);
        $field = new Field('field-participants');
        $field->rename('participants');
        $field->relabel('Participants');
        $field->changeType('repeatable_group');
        $field->configure([
            'rowFields' => [
                [
                    'type' => 'text',
                    'name' => 'name',
                    'label' => 'Name',
                    'required' => true,
                ],
            ],
        ]);
        $step->addStepField(new StepField($step, $field, 'step-field-participants'));

        $this->em->persist($field);
        $this->em->persist($hiveForm);
        $this->em->flush();
    }

    /**
     * @param list<string> $names
     */
    private function press(Crawler $page, string $button, array $names): Crawler
    {
        $form = $page->filter('button[name$="[finish]"]')->form();
        $values = $form->getPhpValues();
        unset($values['hive_flow']['navigator']);
        $values['hive_flow']['navigator']['rows'] = $button;
        $values['hive_flow']['step-participants']['participants'] = array_map(static fn (string $name): array => [
            'name' => $name,
        ], $names);

        return $this->client->request('POST', $form->getUri(), $values);
    }

    /**
     * @return list<string>
     */
    private function names(Crawler $page): array
    {
        return array_values($page->filter('[data-hive-repeatable-target="container"] input[name^="hive_flow[step-participants][participants]"][name$="[name]"]')->each(static fn (Crawler $input): string => (string) $input->attr('value')));
    }
}
