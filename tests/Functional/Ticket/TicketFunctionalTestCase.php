<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Ticket;

use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Form\Domain\Model\StepField;
use Yiggle\Hive\Payment\Domain\Model\FormPaymentSettings;
use Yiggle\Hive\Payment\Domain\Model\PaymentMode;
use Yiggle\Hive\Payment\Domain\Model\PaymentSettings;
use Yiggle\Hive\Payment\Infrastructure\Fake\FakePaymentProvider;
use Yiggle\Hive\Tests\Functional\FunctionalTestCase;
use Yiggle\Hive\Tests\Kernel\TicketTestKernel;
use Yiggle\Hive\Tests\Support\Submission\WebsiteFlowWalker;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;

/**
 * An event that is set up through the admin, and a form that sells its tickets.
 */
abstract class TicketFunctionalTestCase extends FunctionalTestCase
{
    use AtTheDoor;
    use KeepsMails;
    use PlansTimes;

    protected const string EVENTS = '/admin/api/hive/ticket-events';

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->client->disableReboot();
        $this->keepMails();
    }

    /**
     * @param list<array<string, mixed>> $parts each with a name, and an id for the kinds
     * @param list<array<string, mixed>> $kinds each with `opens`, the parts it opens once
     *
     * @return array<string, mixed>
     */
    protected function event(array $parts, array $kinds): array
    {
        return $this->json('POST', self::EVENTS, [
            'title' => 'Park',
            'parts' => $parts,
            'kinds' => array_map(static fn (array $kind): array => [
                'id' => $kind['name'],
                'access' => array_map(static fn (string $part): array => [
                    'part' => $part,
                    'times' => 1,
                    'per' => 'total',
                ], $kind['opens']),
                ...$kind,
            ], $kinds),
        ]);
    }

    /**
     * @param array<string, array<string, array{string, array<string, mixed>}>> $steps type and settings, by field, by step
     */
    protected function form(array $steps, string $uuid = 'park'): void
    {
        $form = new Form($uuid);
        $form->rename('Park');
        foreach ($steps as $name => $fields) {
            $step = new Step($name);
            $form->formSteps()->add($step);
            foreach ($fields as $field => [$type, $config]) {
                $asked = new Field($field);
                $asked->rename($field);
                $asked->relabel($field);
                $asked->changeType($type);
                $asked->configure($config);
                $step->addStepField(new StepField($step, $asked));
            }
        }
        $form->changeMailSettings($form->getMailSettings()
            ->withFromEmail('park@example.test')
            ->withCustomerMail($form->getMailSettings()->customerMail()->withToField('email')));
        $this->em->persist($form);
        $this->em->flush();
        $this->em->clear();
    }

    /**
     * @param array<string, array<string, mixed>> $answers by step
     *
     * @return string where they go after it
     */
    protected function register(array $answers): string
    {
        return $this->complete('park', $answers);
    }

    /**
     * @param array<string, array<string, mixed>> $answers by step
     */
    protected function complete(string $form, array $answers): string
    {
        $next = new WebsiteFlowWalker($this->client)->complete($form, $answers);
        $this->em->clear();

        return $next;
    }

    /**
     * The form is paid online, by a provider that asks what should happen.
     */
    protected function takePayments(): void
    {
        $form = $this->em->find(Form::class, 'park') ?? self::fail('There is no form yet.');
        $this->em->persist(new FormPaymentSettings($form, new PaymentSettings(PaymentMode::Online, FakePaymentProvider::ALIAS)));
        $this->em->flush();
        $this->em->clear();
    }

    protected function pay(string $url): void
    {
        $page = $this->client->request('GET', $url);
        self::assertResponseIsSuccessful();
        $this->client->submit($page->selectButton('Paid')->form());
        $this->em->clear();
    }

    /**
     * @return array{string, array<string, mixed>}
     */
    protected static function choiceOf(string $source): array
    {
        return ['choice_with_price', [
            'optionSource' => $source,
        ]];
    }

    /**
     * @param array<string, mixed> $event
     */
    protected static function kindOf(array $event, string $name): string
    {
        return (string) array_column($event['kinds'], 'id', 'name')[$name];
    }

    /**
     * @return list<Ticket>
     */
    protected function tickets(): array
    {
        $this->em->clear();

        /** @var list<Ticket> */
        return $this->em->createQuery('SELECT ticket FROM ' . Ticket::class . ' ticket ORDER BY ticket.id')->getResult();
    }

    /**
     * @param array<string, mixed> $body
     *
     * @return array<string, mixed>
     */
    protected function json(string $method, string $url, array $body = []): array
    {
        $this->asThePhone();
        $this->client->jsonRequest($method, $url, $body);
        self::assertResponseIsSuccessful((string) $this->client->getResponse()->getContent());
        $answer = json_decode((string) $this->client->getResponse()->getContent() ?: '[]', true, 512, \JSON_THROW_ON_ERROR);

        return \is_array($answer) ? $answer : [];
    }

    #[\Override]
    protected static function getKernelClass(): string
    {
        return TicketTestKernel::class;
    }
}
