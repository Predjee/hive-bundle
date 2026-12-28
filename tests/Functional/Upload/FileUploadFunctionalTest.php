<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Upload;

use League\Flysystem\FilesystemOperator;
use League\Flysystem\StorageAttributes;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\DomCrawler\Field\ChoiceFormField;
use Symfony\Component\DomCrawler\Field\FileFormField;
use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Form\Domain\Mail\AdminMailMode;
use Yiggle\Hive\Form\Domain\Model\AvailabilitySettings;
use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Form\Domain\Model\StepField;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Submission\Domain\Model\SubmissionStatus;
use Yiggle\Hive\Tests\Functional\FunctionalTestCase;
use Yiggle\Hive\Tests\Support\Submission\Submissions;
use Yiggle\Hive\Upload\Domain\Model\FileReference;

final class FileUploadFunctionalTest extends FunctionalTestCase
{
    private const string FIELD = 'hive_flow[documents][doc]';

    private string $pdf;

    private string $text;

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        $dir = sys_get_temp_dir() . '/hive_bundle/fixtures';
        @mkdir($dir, 0777, true);
        $this->pdf = $dir . '/medical.pdf';
        file_put_contents($this->pdf, "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\ntrailer << /Root 1 0 R >>\n%%EOF\n");
        $this->text = $dir . '/fake.pdf';
        file_put_contents($this->text, 'just some text pretending to be a PDF');
        $this->hiveForm();
    }

    public function testUploadSurvivesStepsAndMovesToTheSubmission(): void
    {
        $crawler = $this->client->request('GET', '/_hive/form/uploads');
        self::assertSame('multipart/form-data', $crawler->filter('form')->attr('enctype'));
        $crawler = $this->next($crawler, $this->pdf);

        self::assertCount(1, $crawler->filter('input[name="hive_flow[contact][name]"]'));
        $crawler = $this->client->submit($crawler->filter('button[name$="[back]"]')->form());

        self::assertSame('medical.pdf', trim($crawler->filter('.hive-file-name')->text()));
        $crawler = $this->next($crawler);
        $this->client->submit($crawler->filter('button[name$="[finish]"]')->form([
            'hive_flow[contact][name]' => 'Ann',
        ]));

        $submission = $this->em->getRepository(Submission::class)->findAll()[0];
        $files = FileReference::listFrom($submission->getData()['documents']['doc'] ?? null);
        self::assertCount(1, $files);
        self::assertSame('medical.pdf', $files[0]->name);
        self::assertSame('application/pdf', $files[0]->mimeType);
        self::assertTrue($this->filesystem()->fileExists('submissions/' . $submission->getUuid() . '/' . $files[0]->id));
        self::assertFalse($this->filesystem()->fileExists('tmp/' . $files[0]->id));
    }

    public function testARefusedSubmissionLosesNoFileAndLeavesNone(): void
    {
        [$waiting, $kept] = [$this->filesIn('tmp'), $this->filesIn('submissions')];
        $crawler = $this->next($this->client->request('GET', '/_hive/form/uploads'), $this->pdf);
        $form = $this->em->find(Form::class, 'uploads') ?? self::fail('No form.');
        $form->changeAvailability(new AvailabilitySettings(maxRegistrations: 1));
        $this->em->persist(Submissions::make($form, 'somebody-else', data: [], status: SubmissionStatus::Completed));
        $this->em->flush();
        $finish = $crawler->filter('button[name$="[finish]"]')->form([
            'hive_flow[contact][name]' => 'Ann',
        ]);

        $this->client->submit($finish);

        self::assertSame(1, $this->em->getRepository(Submission::class)->count());
        self::assertSame([$waiting + 1, $kept], [$this->filesIn('tmp'), $this->filesIn('submissions')], 'Full: the file waits where it was.');

        $form = $this->em->find(Form::class, 'uploads') ?? self::fail('No form.');
        $form->changeAvailability(new AvailabilitySettings(maxRegistrations: 2));
        $this->em->flush();
        $this->client->submit($finish);

        self::assertSame(2, $this->em->getRepository(Submission::class)->count());
        self::assertSame([$waiting, $kept + 1], [$this->filesIn('tmp'), $this->filesIn('submissions')]);
    }

    public function testAFileThatWaitedTooLongIsAskedForAgain(): void
    {
        $crawler = $this->next($this->client->request('GET', '/_hive/form/uploads'), $this->pdf);
        $this->filesystem()->deleteDirectory('tmp');

        $this->client->submit($crawler->filter('button[name$="[finish]"]')->form([
            'hive_flow[contact][name]' => 'Ann',
        ]));

        self::assertStringContainsString('add it again', (string) $this->client->getResponse()->getContent());
        self::assertSame(0, $this->em->getRepository(Submission::class)->count());
    }

    public function testASignatureIsKeptAsAPicture(): void
    {
        $form = $this->em->find(Form::class, 'uploads');
        self::assertNotNull($form);
        $form->formSteps()->ordered()[0]->getStepFields()[0]->getField()->changeType(CoreFieldType::SIGNATURE);
        $this->em->flush();
        $picture = \dirname($this->pdf) . '/signature.png';
        file_put_contents($picture, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==', true));

        $crawler = $this->next($this->client->request('GET', '/_hive/form/uploads'), $this->pdf);
        self::assertStringContainsString('not an allowed file type', $crawler->filter('.hive-signature')->text(), 'Only a picture is a signature.');
        $crawler = $this->next($crawler, $picture);
        self::assertCount(1, $crawler->filter('input[name="hive_flow[contact][name]"]'));
        $this->client->submit($crawler->filter('button[name$="[back]"]')->form());
        self::assertSelectorTextContains('.hive-signature__done', 'You signed this.');
    }

    public function testContentDecidesTheTypeNotTheExtension(): void
    {
        $crawler = $this->next($this->client->request('GET', '/_hive/form/uploads'), $this->text);

        self::assertStringContainsString('"fake.pdf" is not an allowed file type.', $crawler->filter('.hive-file-upload')->text());
        self::assertCount(0, $crawler->filter('input[name="hive_flow[contact][name]"]'));
    }

    public function testRequiredUploadCannotBeSkipped(): void
    {
        $crawler = $this->next($this->client->request('GET', '/_hive/form/uploads'));

        self::assertCount(0, $crawler->filter('input[name="hive_flow[contact][name]"]'));
        self::assertCount(1, $crawler->filter('.hive-file-upload .hive-error, .hive-file-upload [id$="_error1"]'));
    }

    public function testOtherVisitorsFilesCannotBeClaimed(): void
    {
        $foreign = FileReference::create('secret.pdf', 10, 'application/pdf');
        $this->filesystem()->write('tmp/' . $foreign->id, 'secret');

        $crawler = $this->client->request('GET', '/_hive/form/uploads');
        $values = $crawler->filter('button[name$="[next]"]')->form()->getPhpValues();
        $values['hive_flow']['documents']['doc']['kept'] = [$foreign->id];
        $values['hive_flow']['next'] = '';
        $crawler = $this->client->request('POST', '/_hive/form/uploads', $values);

        self::assertCount(0, $crawler->filter('.hive-file-name'));
        self::assertCount(0, $crawler->filter('input[name="hive_flow[contact][name]"]'));
    }

    public function testRemovedFileIsDropped(): void
    {
        $crawler = $this->next($this->client->request('GET', '/_hive/form/uploads'), $this->pdf);
        $crawler = $this->client->submit($crawler->filter('button[name$="[back]"]')->form());
        $form = $crawler->filter('button[name$="[next]"]')->form();
        $remove = $form[self::FIELD . '[remove]'];
        self::assertIsArray($remove);
        self::assertInstanceOf(ChoiceFormField::class, $remove[0]);
        $remove[0]->tick();
        $crawler = $this->client->submit($form);

        self::assertCount(0, $crawler->filter('.hive-file-name'));
        self::assertCount(0, $crawler->filter('input[name="hive_flow[contact][name]"]'), 'The field is required, so the step stays open.');
    }

    public function testAdminDownloadOnlyServesFilesOfTheSubmission(): void
    {
        $crawler = $this->next($this->client->request('GET', '/_hive/form/uploads'), $this->pdf);
        $this->client->submit($crawler->filter('button[name$="[finish]"]')->form([
            'hive_flow[contact][name]' => 'Ann',
        ]));
        $submission = $this->em->getRepository(Submission::class)->findAll()[0];
        $file = FileReference::listFrom($submission->getData()['documents']['doc'])[0];

        $this->client->request('GET', sprintf('/admin/api/hive/submissions/%s/files/%s', $submission->getUuid(), $file->id));
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'application/octet-stream');
        self::assertStringContainsString('attachment; filename=medical.pdf', (string) $this->client->getResponse()->headers->get('Content-Disposition'));
        self::assertStringStartsWith('%PDF', (string) $this->client->getInternalResponse()->getContent());

        $this->expectLoggedErrors('/NotFoundHttpException/');
        $this->client->request('GET', sprintf('/admin/api/hive/submissions/%s/files/%s', $submission->getUuid(), str_repeat('a', 32)));
        self::assertResponseStatusCodeSame(404);
    }

    private function filesIn(string $directory): int
    {
        return \count(array_filter($this->filesystem()->listContents($directory, true)->toArray(), static fn (StorageAttributes $found): bool => $found->isFile()));
    }

    private function next(Crawler $crawler, ?string $upload = null): Crawler
    {
        $form = $crawler->filter('button[name$="[next]"], button[name$="[finish]"]')->first()->form();
        if ($upload !== null) {
            $field = $form[self::FIELD . '[upload]'];
            self::assertInstanceOf(FileFormField::class, $field);
            $field->upload($upload);
        }

        return $this->client->submit($form);
    }

    private function filesystem(): FilesystemOperator
    {
        $filesystem = self::getContainer()->get('yiggle_hive.uploads.filesystem');
        self::assertInstanceOf(FilesystemOperator::class, $filesystem);

        return $filesystem;
    }

    private function hiveForm(): void
    {
        $this->client->disableReboot();
        $hiveForm = new Form('uploads');
        $hiveForm->rename('Uploads');
        $hiveForm->changeMailSettings($hiveForm->getMailSettings()->withAdminMail($hiveForm->getMailSettings()->adminMail()->withMode(AdminMailMode::None)));
        $hiveForm->changeMailSettings($hiveForm->getMailSettings()->withCustomerMail($hiveForm->getMailSettings()->customerMail()->withDisabled(true)));
        foreach ([['documents', 'doc', 'file_upload', [
            'kinds' => ['pdf'],
        ]], ['contact', 'name', 'text', []]] as $position => [$stepId, $name, $type, $config]) {
            $step = new Step($stepId);
            $step->retitle(ucfirst($stepId));
            $step->placeAt($position);
            $hiveForm->formSteps()->add($step);
            $field = new Field($stepId . '-' . $name);
            $field->rename($name);
            $field->relabel($name);
            $field->changeType($type);
            $field->configure($config);
            $link = new StepField($step, $field);
            $link->makeRequired(true);
            $step->addStepField($link);
            $this->em->persist($field);
        }
        $this->em->persist($hiveForm);
        $this->em->flush();
    }
}
