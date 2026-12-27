<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Submission;

use Yiggle\Hive\Form\Domain\Mail\AdminMailMode;
use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Form\Domain\Model\StepField;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Tests\Functional\FunctionalTestCase;

final class UnknownFieldTypeFunctionalTest extends FunctionalTestCase
{
    public function testAQuestionOfATypeThatIsGoneIsLeftOutAndTheRestIsSent(): void
    {
        $this->client->disableReboot();
        $form = new Form('gone');
        $form->rename('Gone');
        $form->changeMailSettings($form->getMailSettings()->withAdminMail($form->getMailSettings()->adminMail()->withMode(AdminMailMode::None))->withCustomerMail($form->getMailSettings()->customerMail()->withDisabled(true)));
        $step = new Step('only')->retitle('Only step');
        $form->formSteps()->add($step);
        foreach ([['name', 'text', 'Name', false], ['seat', 'seat_map', 'Your seat', true]] as $position => [$name, $type, $label, $required]) {
            $field = new Field($name . '-field');
            $field->rename($name);
            $field->relabel($label);
            $field->changeType($type);
            $this->em->persist($field);
            $question = new StepField($step, $field);
            $question->placeAt($position);
            $question->makeRequired($required);
            $step->addStepField($question);
        }
        $this->em->persist($form);
        $this->em->flush();

        $page = $this->client->request('GET', '/_hive/form/gone');
        self::assertResponseIsSuccessful();
        self::assertStringNotContainsString('Your seat', $page->text());
        $this->client->submit($page->filter('button[name$="[finish]"]')->form([
            'hive_flow[only][name]' => 'Ann',
        ]));

        self::assertSame([
            'only' => [
                'name' => 'Ann',
            ],
        ], $this->em->getRepository(Submission::class)->findAll()[0]->getData());
    }
}
