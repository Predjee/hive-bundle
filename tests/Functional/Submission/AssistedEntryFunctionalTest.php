<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Submission;

use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Tests\Functional\FunctionalTestCase;
use Yiggle\Hive\Tests\Support\Shared\FixedEditors;

final class AssistedEntryFunctionalTest extends FunctionalTestCase
{
    use OpensFormPreview;

    public function testAnEditorFillsInAFormForSomebody(): void
    {
        $this->createWizard();
        $this->client->request('GET', '/admin/api/hive/forms/preview-form/entry-link');
        self::assertResponseStatusCodeSame(409, 'Nobody can fill in a draft.');

        $this->em->find(Form::class, 'preview-form')?->publish();
        $this->em->flush();
        $this->client->request('GET', '/admin/api/hive/forms/preview-form/entry-link');
        self::assertResponseIsSuccessful();
        $this->client->request('GET', json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR)['url']);
        self::assertResponseRedirects('/_hive/form/preview-form?_locale=en');
        $crawler = $this->client->followRedirect();
        self::assertCount(1, $crawler->filter('.hive-preview-banner'));

        $form = $crawler->filter('button[name$="[finish]"]')->form();
        $values = $form->getPhpValues();
        $values['hive_flow']['contact']['email'] = 'ada@example.test';
        $this->client->request('POST', $form->getUri(), $values);

        $submissions = $this->em->getRepository(Submission::class)->findAll();
        self::assertCount(1, $submissions);
        self::assertSame(FixedEditors::EDITOR, $submissions[0]->getEnteredBy());
        self::assertResponseRedirects('http://localhost/admin/#/forms/preview-form/submissions?submission=' . $submissions[0]->getUuid());

        $crawler = $this->client->request('GET', '/_hive/form/preview-form');
        self::assertCount(0, $crawler->filter('.hive-preview-banner'));
        self::assertCount(1, $crawler->filter('button[name$="[finish]"]'), 'The next visitor starts with an empty form.');
    }
}
