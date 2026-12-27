<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Crm;

use Symfony\Component\HttpFoundation\File\UploadedFile;
use Yiggle\Hive\Crm\Application\Consent\MailConsentsInterface;
use Yiggle\Hive\Crm\Application\People\NewPerson;

final class ImportContactsFunctionalTest extends CrmFunctionalTestCase
{
    private const string LIST = "E-mail;Naam;Kleur\njan@example.test;Jan de Bakker;Rood\nnobody;Piet;\nJAN@example.test;Jan;\nels@example.test;Els;Blauw\n";

    public function testTheListIsReadBeforeAnybodyIsAdded(): void
    {
        $preview = $this->send('/preview');

        self::assertSame(4, $preview['rows']);
        self::assertSame([[
            'header' => 'E-mail',
            'example' => 'jan@example.test',
            'column' => 'email',
        ], [
            'header' => 'Naam',
            'example' => 'Jan de Bakker',
            'column' => 'name',
        ], [
            'header' => 'Kleur',
            'example' => 'Rood',
            'column' => null,
        ]], $preview['columns']);
        self::assertSame([], $this->people()->people);
    }

    public function testEverybodyBecomesOneContactAndWhoWithdrewStaysWithdrawn(): void
    {
        $els = $this->people()->add(new NewPerson('els@example.test', 'Els'));
        $first = $this->send('', [
            'columns' => ['email', 'name', ''],
            'consent' => 'Newsletter of our old site',
        ]);

        self::assertSame([
            'added' => 1,
            'completed' => 0,
            'known' => 2,
            'no_email' => 1,
        ], $first['counts']);
        self::assertSame([[3], null], [$first['without'], $first['next']]);
        self::assertCount(2, $this->people()->people);
        $consents = self::getContainer()->get('test.mail_consents');
        self::assertInstanceOf(MailConsentsInterface::class, $consents);
        self::assertTrue($consents->mayBeMailed('jan@example.test'));

        $consents->withdraw((string) $els->email);
        $this->send('', [
            'columns' => ['email', 'name', ''],
            'consent' => 'Newsletter of our old site',
        ]);
        self::assertFalse($consents->mayBeMailed('els@example.test'));
    }

    public function testWithoutAnEmailColumnNothingIsAdded(): void
    {
        $this->expectLoggedErrors('/BadRequestHttpException/');
        $this->upload('', [
            'columns' => ['', 'name', ''],
        ]);

        self::assertResponseStatusCodeSame(400);
    }

    /**
     * @param array<string, mixed> $fields
     *
     * @return array<string, mixed>
     */
    private function send(string $path, array $fields = []): array
    {
        $this->upload($path, $fields);
        self::assertResponseIsSuccessful();

        return (array) json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
    }

    /**
     * @param array<string, mixed> $fields
     */
    private function upload(string $path, array $fields): void
    {
        $file = (string) tempnam(sys_get_temp_dir(), 'hive');
        file_put_contents($file, self::LIST);
        $this->client->request('POST', '/admin/api/hive/contact-import' . $path, $fields, [
            'file' => new UploadedFile($file, 'list.csv', 'text/csv', test: true),
        ], [
            'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
        ]);
    }
}
