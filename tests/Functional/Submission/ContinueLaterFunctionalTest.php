<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Submission;

use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Form\Domain\Model\StepField;
use Yiggle\Hive\Submission\Domain\Model\SavedAnswers;
use Yiggle\Hive\Submission\Infrastructure\Doctrine\DoctrineSavedAnswersRepository;
use Yiggle\Hive\Tests\Functional\FunctionalTestCase;

/**
 * Stop halfway through a form, and go on in another browser with the link in a mail.
 */
final class ContinueLaterFunctionalTest extends FunctionalTestCase
{
    private const string FORM = '/_hive/form/long';

    public function testWhatWasSavedAndTypedComesBackWithTheLinkOnly(): void
    {
        $this->form();
        $crawler = $this->client->request('GET', self::FORM);
        $crawler = $this->client->submit($crawler->filter('button[name$="[next]"]')->form([
            'hive_flow[first][name]' => 'Ann Peters',
        ]));
        $later = $crawler->filter('.hive-later button')->form([
            'hive_flow[second][city]' => 'Gent',
            'hive_flow[second][age]' => 'old',
        ]);
        $this->client->submit($later, [
            'hive_later_email' => 'nobody',
        ]);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('[role=alert]', 'This is no email address');
        $this->client->submitForm('Mail me the link', [
            'hive_later_email' => 'ann@example.test',
        ]);
        self::assertSelectorTextContains('[role=status]', 'on its way to ann@example.test');
        $mail = self::getMailerMessage();
        self::assertNotNull($mail);
        self::assertSame(1, preg_match('#/_hive/form/long/continue/[0-9a-f]{64}#', (string) quoted_printable_decode($mail->toString()), $link));

        $saved = $this->em->getRepository(SavedAnswers::class)->findAll();
        self::assertCount(1, $saved);
        foreach (['Ann', 'Gent', 'ann@example.test'] as $said) {
            self::assertStringNotContainsString($said, (string) base64_decode($saved[0]->getSealed(), true), 'Without the link nobody reads it.');
        }

        $this->client->getCookieJar()->clear();
        $this->client->request('GET', $link[0]);
        self::assertResponseRedirects();
        $crawler = $this->client->followRedirect();
        self::assertInputValueSame('hive_flow[second][city]', 'Gent');
        self::assertInputValueSame('hive_flow[second][age]', '', 'What was wrong is asked again.');
        $this->client->submit($crawler->filter('button[name$="[back]"]')->form());
        self::assertInputValueSame('hive_flow[first][name]', 'Ann Peters');
    }

    public function testALinkThatIsTooOldSaysSoAndIsCleanedUp(): void
    {
        $form = $this->form();
        $this->em->persist(new SavedAnswers(hash('sha256', 'find:' . str_repeat('a', 64)), $form, 'x', new \DateTimeImmutable('-1 minute')));
        $this->em->flush();
        $this->client->request('GET', self::FORM . '/continue/' . str_repeat('a', 64));
        self::assertResponseStatusCodeSame(410);
        self::assertSelectorTextContains('[role=alert]', 'too old');

        self::assertSame(1, new DoctrineSavedAnswersRepository($this->em)->removeExpired(new \DateTimeImmutable()));
        self::assertSame(0, $this->em->getRepository(SavedAnswers::class)->count([]));
    }

    public function testTheAnswerIsInTheLanguageOfTheForm(): void
    {
        $this->form();
        $this->client->request('GET', self::FORM . '?_locale=nl');
        self::assertSelectorExists('html[lang=nl]');
        $this->client->submitForm('Mail me de link', [
            'hive_later_email' => 'nobody',
        ]);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorExists('html[lang=nl]');
        self::assertSelectorExists('turbo-frame#hive-frame-long .hive-shell .hive-input', 'The frame takes its house style along.');
    }

    public function testAFormThatDoesNotOfferItHasNoButtonAndNoAddress(): void
    {
        $form = $this->form();
        $form->changeSubmissionSettings($form->getSubmissionSettings()->withContinueLater(false));
        $this->em->flush();
        $this->client->request('GET', self::FORM);
        self::assertSelectorNotExists('.hive-later');
        $this->expectLoggedErrors('/Not Found/');
        $this->client->request('POST', self::FORM . '/later');
        self::assertResponseStatusCodeSame(404);
    }

    private function form(): Form
    {
        $this->client->disableReboot();
        $form = new Form('long');
        $form->rename('Long form')->changeSubmissionSettings($form->getSubmissionSettings()->withContinueLater(true));
        $this->field($this->step($form, 'first', 'First', 0), 'name', CoreFieldType::TEXT, 0);
        $second = $this->step($form, 'second', 'Second', 1);
        $this->field($second, 'city', CoreFieldType::TEXT, 0);
        $this->field($second, 'age', CoreFieldType::NUMBER, 1);
        $this->save($form);

        return $form;
    }

    private function step(Form $hiveForm, string $uuid, string $title, int $position): Step
    {
        $step = new Step($uuid);
        $step->retitle($title);
        $step->placeAt($position);
        $hiveForm->formSteps()->add($step);

        return $step;
    }

    private function field(Step $step, string $name, string $type, int $position): StepField
    {
        $field = new Field($step->getUuid() . '-' . $name);
        $field->rename($name);
        $field->relabel($name);
        $field->changeType($type);
        $link = new StepField($step, $field);
        $link->placeAt($position);
        $step->addStepField($link);
        $this->em->persist($field);

        return $link;
    }

    private function save(Form $hiveForm): void
    {
        $this->em->persist($hiveForm);
        $this->em->flush();
    }
}
