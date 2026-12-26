<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Form;

use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Form\Domain\Model\StepField;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Tests\Functional\FunctionalTestCase;
use Yiggle\Hive\Tests\Functional\Submission\OpensFormPreview;
use Yiggle\Hive\Tests\Support\Shared\FixedEditors;

final class FormVersionsFunctionalTest extends FunctionalTestCase
{
    use OpensFormPreview;

    private const string API = '/admin/api/hive/forms/preview-form';

    private const string PAGE = '/_hive/form/preview-form';

    private const string STEP = '5c2a7e41-0d3b-4f6a-8e19-7b4c2d9f1a03';

    public function testSavedChangesStayHiddenUntilTheyArePublished(): void
    {
        $this->createOnlineForm();

        $saved = $this->relabel('New question', 'draft');
        self::assertTrue($saved['changesWaiting']);
        self::assertSame('New question', self::label($saved), 'The editor works on with the change.');
        self::assertStringNotContainsString('New question', $this->visit());

        // A save elsewhere in the admin says nothing about publishing.
        $elsewhere = $this->save([
            ...$saved,
            'title' => 'Renamed',
        ]);
        self::assertTrue($elsewhere['changesWaiting']);
        self::assertStringNotContainsString('New question', $this->visit());

        $published = $this->save($elsewhere, 'publish');
        self::assertFalse($published['changesWaiting']);
        self::assertStringContainsString('New question', $this->visit());
    }

    public function testThePreviewShowsTheChangesThatWait(): void
    {
        $this->createOnlineForm();
        $this->relabel('New question', 'draft');

        $this->openPreview();
        $this->client->request('GET', self::PATH);

        self::assertStringContainsString('New question', (string) $this->client->getResponse()->getContent());
        self::assertStringNotContainsString('New question', $this->visit(), 'The live form stays as it was for an editor too.');
    }

    public function testAVisitorAnswersTheVersionThatIsLive(): void
    {
        $this->createOnlineForm();
        $before = self::label($this->detail());
        $this->relabel('New question', 'draft');

        $this->finishForm();

        $submissions = $this->em->getRepository(Submission::class)->findAll();
        self::assertCount(1, $submissions);
        self::assertSame('preview-form', $submissions[0]->getForm()->getUuid());
        self::assertSame($before, $submissions[0]->getDefinition()->fields()[0]->label);
    }

    public function testEveryVersionIsKeptAndCanBePutBack(): void
    {
        $this->createOnlineForm();
        $original = $this->detail();
        $this->relabel('Second', 'publish');
        $this->relabel('Third', 'draft');

        $versions = $this->get(self::API . '/versions')['versions'];
        self::assertSame([2, 1], array_column($versions, 'number'), 'What waits is no version yet.');
        self::assertSame([true, false], array_column($versions, 'live'));
        self::assertSame([FixedEditors::EDITOR_NAME, null], array_column($versions, 'publishedBy'));
        self::assertNull($versions[1]['publishedAt'], 'The first one was online before versions were kept.');

        $first = $this->get(self::API . '/versions/1');
        self::assertSame(self::label($original), self::label($first));
        $restored = $this->save([
            ...$this->detail(),
            'steps' => $first['steps'],
        ], 'publish');
        self::assertSame(self::label($original), self::label($restored));
        self::assertCount(3, $this->get(self::API . '/versions')['versions']);
    }

    public function testChangingItBackLeavesNothingWaiting(): void
    {
        $this->createOnlineForm();
        $original = $this->detail();
        $waiting = $this->relabel('New question', 'draft');

        $back = $this->save([
            ...$waiting,
            'steps' => $original['steps'],
        ], 'draft');

        self::assertFalse($back['changesWaiting']);
    }

    public function testAFormThatGoesOfflineHasNothingWaiting(): void
    {
        $this->createOnlineForm();
        $waiting = $this->relabel('New question', 'draft');

        $offline = $this->save([
            ...$waiting,
            'status' => 'draft',
        ]);
        self::assertFalse($offline['changesWaiting']);

        $this->save([
            ...$offline,
            'status' => 'online',
        ]);
        self::assertStringContainsString('New question', $this->visit());
    }

    private function createOnlineForm(): void
    {
        $this->client->disableReboot();
        $form = new Form('preview-form');
        $form->rename('Contact');
        $step = new Step(self::STEP);
        $step->retitle('Contact');
        $form->formSteps()->add($step);
        $field = new Field();
        $field->rename('name')->relabel('Old question')->changeType('text');
        $step->addStepField(new StepField($step, $field));
        $this->em->persist($field);
        $this->em->persist($form);
        $this->em->flush();
        $this->em->clear();
    }

    private function finishForm(): void
    {
        $crawler = $this->client->request('GET', self::PAGE);
        $form = $crawler->filter('button[name$="[finish]"]')->form();
        $values = $form->getPhpValues();
        $values['hive_flow'][self::STEP]['name'] = 'Ada';
        $this->client->request('POST', $form->getUri(), $values);
        self::assertResponseStatusCodeSame(303);
    }

    /**
     * @return array<string, mixed>
     */
    private function relabel(string $label, string $action): array
    {
        $form = $this->detail();
        $form['steps'][0]['fields'][0]['label'] = $label;

        return $this->save($form, $action);
    }

    /**
     * @param array<string, mixed> $form
     *
     * @return array<string, mixed>
     */
    private function save(array $form, ?string $action = null): array
    {
        $this->client->request('PUT', self::API . ($action === null ? '' : '?action=' . $action), server: [
            'CONTENT_TYPE' => 'application/json',
        ], content: json_encode($form, \JSON_THROW_ON_ERROR));
        self::assertResponseIsSuccessful();

        return $this->json();
    }

    /**
     * @return array<string, mixed>
     */
    private function detail(): array
    {
        return $this->get(self::API);
    }

    /**
     * @return array<string, mixed>
     */
    private function get(string $url): array
    {
        $this->client->request('GET', $url);
        self::assertResponseIsSuccessful();

        return $this->json();
    }

    /**
     * @return array<string, mixed>
     */
    private function json(): array
    {
        $data = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($data);

        return $data;
    }

    private function visit(): string
    {
        $this->client->request('GET', self::PAGE);
        self::assertResponseIsSuccessful();

        return (string) $this->client->getResponse()->getContent();
    }

    /**
     * @param array<string, mixed> $form
     */
    private static function label(array $form): string
    {
        return $form['steps'][0]['fields'][0]['label'];
    }
}
