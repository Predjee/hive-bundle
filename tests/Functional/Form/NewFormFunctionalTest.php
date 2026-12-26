<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Form;

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Response;
use Yiggle\Hive\Ordering\Domain\Model\ShopSettings;
use Yiggle\Hive\Tests\Functional\FunctionalTestCase;

final class NewFormFunctionalTest extends FunctionalTestCase
{
    private const string URI = '/admin/api/hive/forms';

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->client->disableReboot();
    }

    /**
     * @param list<string> $questions
     */
    #[DataProvider('templates')]
    public function testAFormStartsWithTheQuestionsOfItsTemplate(string $template, int $steps, array $questions): void
    {
        $form = $this->create([
            'title' => 'New',
            'template' => $template,
        ]);

        self::assertCount($steps, $form['steps']);
        self::assertSame($questions, array_column(array_merge(...array_column($form['steps'], 'fields')), 'name'));
        self::assertSame('draft', $form['status']);
        self::assertSame('email', $form['customerEmailToField']);

        // Everything a template places is something the editor can save again.
        $this->send('PUT', self::URI . '/' . $form['id'], [
            ...$form,
            'status' => 'online',
        ]);
        self::assertResponseIsSuccessful();
        self::assertSame('online', $this->json()['status']);
    }

    /**
     * @return iterable<string, array{string, int, list<string>}>
     */
    public static function templates(): iterable
    {
        yield 'contact' => ['form.contact', 1, ['first_name', 'last_name', 'email', 'phone', 'message']];
        yield 'registration' => ['form.registration', 2, ['first_name', 'last_name', 'email', 'phone', 'remarks']];
        yield 'quote' => ['form.quote', 2, ['request', 'wanted_by', 'attachment', 'company', 'first_name', 'last_name', 'email', 'phone']];
        yield 'newsletter' => ['form.newsletter', 1, ['first_name', 'email', 'mail_consent']];
    }

    public function testTheBusinessHearsAboutTheSubmissionsOfANewForm(): void
    {
        self::assertSame([], $this->create([
            'title' => 'Before anybody filled in the settings',
        ])['receivers'] ?? []);

        $settings = new ShopSettings();
        $settings->changeInvoicing($settings->invoicing()->withInvoiceEmail('shop@example.test'));
        $this->em->persist($settings);
        $this->em->flush();

        self::assertSame(['shop@example.test'], array_column($this->create([
            'title' => 'New',
        ])['receivers'], 'email'));
    }

    public function testAnEmptyFormHasNoSteps(): void
    {
        self::assertSame([], $this->create([
            'title' => 'New',
            'template' => 'blank',
        ])['steps']);
    }

    public function testACopyIsAFormOfItsOwn(): void
    {
        $original = $this->create([
            'title' => 'Walk 2026',
            'template' => 'form.registration',
        ]);
        $original['status'] = 'online';
        $original['steps'][1]['conditions'] = [
            'match' => 'all',
            'rules' => [[
                'field' => [
                    'step' => $original['steps'][0]['id'],
                    'name' => 'phone',
                ],
                'operator' => 'is_filled',
                'value' => null,
            ]],
        ];
        $this->send('PUT', self::URI . '/' . $original['id'], $original);
        self::assertResponseIsSuccessful();

        $this->send('POST', self::URI . '/' . $original['id'] . '/copy', [
            'title' => 'Walk 2027',
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);
        $copy = $this->form((string) $this->json()['id']);

        self::assertSame('Walk 2027', $copy['title']);
        self::assertSame('draft', $copy['status']);
        self::assertSame(array_column($original['steps'], 'title'), array_column($copy['steps'], 'title'));
        self::assertSame($copy['steps'][0]['id'], $copy['steps'][1]['conditions']['rules'][0]['field']['step']);
        self::assertSame([], array_intersect(self::ids($original), self::ids($copy)));
        self::assertSame('online', $this->form((string) $original['id'])['status']);
    }

    public function testACopyNeedsAName(): void
    {
        $id = $this->create([
            'title' => 'Walk',
            'template' => 'form.contact',
        ])['id'];

        $this->send('POST', self::URI . '/' . $id . '/copy', [
            'title' => '',
        ]);

        self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    /**
     * @param array<string, mixed> $form
     *
     * @return list<string>
     */
    private static function ids(array $form): array
    {
        $ids = [$form['id']];
        foreach ($form['steps'] as $step) {
            $ids = [...$ids, $step['id'], ...array_column($step['fields'], 'id')];
        }

        return $ids;
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     */
    private function create(array $payload): array
    {
        $this->send('POST', self::URI, $payload);
        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);

        return $this->form((string) $this->json()['id']);
    }

    /**
     * @return array<string, mixed>
     */
    private function form(string $id): array
    {
        $this->client->request('GET', self::URI . '/' . $id);
        self::assertResponseIsSuccessful();

        return $this->json();
    }

    /**
     * @return array<string, mixed>
     */
    private function json(): array
    {
        return json_decode((string) $this->client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function send(string $method, string $uri, array $payload): void
    {
        $this->client->request($method, $uri, server: [
            'CONTENT_TYPE' => 'application/json',
        ], content: json_encode($payload, \JSON_THROW_ON_ERROR));
    }
}
