<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Integration\Submission\UserInterface\Twig;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Twig\Environment;
use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Form\Domain\Model\StepField;
use Yiggle\Hive\Tests\Integration\IntegrationTestCase;

final class HiveFormTwigFunctionTest extends IntegrationTestCase
{
    public function testItRendersTheWizardPostingToItsOwnRoute(): void
    {
        $this->createWizard('twig-wizard');
        $this->pushRequest();

        $html = $this->render('{{ hive_form("twig-wizard") }}');

        self::assertStringContainsString('action="/_hive/form/twig-wizard?_locale=en"', $html);
        self::assertStringContainsString('hive_flow[step-contact][name]', $html);
    }

    public function testItTakesWhatTheFormSelectionOfAPageGives(): void
    {
        $this->createWizard('twig-wizard');
        $this->pushRequest();
        $template = '{{ hive_form(content.form) }}';

        self::assertStringContainsString('hive_flow[step-contact][name]', $this->render($template, [
            'content' => [
                'form' => $this->em->find(Form::class, 'twig-wizard'),
            ],
        ]));
        self::assertSame('', trim($this->render($template, [
            'content' => [
                'form' => null,
            ],
        ])));
    }

    public function testUnknownFormRendersNothing(): void
    {
        $this->pushRequest();

        self::assertSame('', trim($this->render('{{ hive_form("unknown") }}')));
    }

    public function testWithoutRequestItRendersNothing(): void
    {
        $this->createWizard('twig-wizard');

        self::assertSame('', trim($this->render('{{ hive_form("twig-wizard") }}')));
    }

    /**
     * @param array<string, mixed> $context
     */
    private function render(string $template, array $context = []): string
    {
        $twig = self::getContainer()->get('twig');
        self::assertInstanceOf(Environment::class, $twig);

        return $twig->createTemplate($template)->render($context);
    }

    private function pushRequest(): void
    {
        $request = Request::create('/some-page');
        $request->setSession(new Session(new MockArraySessionStorage()));

        $stack = self::getContainer()->get('request_stack');
        self::assertInstanceOf(RequestStack::class, $stack);
        $stack->push($request);
    }

    private function createWizard(string $uuid): void
    {
        $form = new Form($uuid);
        $form->rename('Twig wizard');

        $step = new Step('step-contact');
        $step->retitle('Contact');
        $form->formSteps()->add($step);

        $field = new Field('field-name');
        $field->rename('name');
        $field->relabel('Name');
        $field->changeType('text');
        $step->addStepField(new StepField($step, $field, 'step-field-name'));

        $this->em->persist($field);
        $this->em->persist($form);
        $this->em->flush();
    }
}
