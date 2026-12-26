<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Crm;

use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Submission\Domain\Model\SubmissionStatus;

/**
 * Who meets what a group asks, now.
 */
final class ContactGroupsFunctionalTest extends CrmFunctionalTestCase
{
    private const string URL = '/admin/api/hive/contact-groups';

    public function testAGroupHoldsWhoBoughtWhatItAsks(): void
    {
        $this->janAndMia();

        self::assertSame(['c1', 'c2'], $this->members([]));
        self::assertSame(['c1', 'c2'], $this->members([
            'groupForms' => ['checkout'],
        ]));
        self::assertSame([], $this->members([
            'groupForms' => ['another'],
        ]));
        self::assertSame(['c1'], $this->members([
            'groupBought' => 'anything',
        ]), 'Mia did not pay.');
        self::assertSame(['c1'], $this->members([
            'groupBought' => 'products',
            'groupProducts' => [$this->shirt->getId()],
            'groupBoughtWithin' => 1,
        ]));
        self::assertSame([], $this->members([
            'groupBought' => 'products',
            'groupProducts' => ['another'],
        ]));
        self::assertSame(['c1'], $this->members([
            'groupBought' => 'anything',
            'groupSpent' => 20,
        ]));
        self::assertSame([], $this->members([
            'groupBought' => 'anything',
            'groupSpent' => 21,
        ]));
        self::assertSame([], $this->members([
            'groupMayBeMailed' => true,
        ]));
    }

    public function testWhoWasHereLatelyWithAnotherContactIsNotQuiet(): void
    {
        $this->janAndMia();
        $quiet = [
            'groupQuietMonths' => 6,
        ];
        self::assertSame([], $this->members($quiet));
        $this->em->createQuery('UPDATE ' . Submission::class . ' submission SET submission.createdAt = :long WHERE submission.progress.status = :completed')
            ->execute([
                'long' => new \DateTimeImmutable('-7 months'),
                'completed' => SubmissionStatus::Completed,
            ]);
        self::assertSame(['c1'], $this->members($quiet));
        $this->client->jsonRequest('POST', '/admin/api/hive/contacts/c1/merge', [
            'into' => 'c2',
        ]);
        self::assertSame([], $this->members($quiet));
        self::assertSame(['c2'], $this->members([
            'groupBought' => 'anything',
        ]), 'The person counts, under the contact that stands for them.');
    }

    public function testAGroupIsKeptChangedAndRemoved(): void
    {
        $this->client->jsonRequest('POST', self::URL, [
            'name' => ' ',
        ]);
        self::assertResponseStatusCodeSame(400);
        $this->client->jsonRequest('POST', self::URL, [
            'name' => 'Customers',
            'groupBought' => 'anything',
            'groupSpent' => null,
            'unknown' => 'x',
        ]);
        self::assertResponseStatusCodeSame(201);
        $group = $this->json(self::URL)['_embedded']['hive_contact_groups'][0];
        self::assertSame(['Customers', 0], [$group['label'], $group['people']]);
        self::assertSame(['groupBought', 'id', 'name'], array_keys($this->json(self::URL . '/' . $group['id'])));

        $this->client->jsonRequest('PUT', self::URL . '/' . $group['id'], [
            'name' => 'Everybody',
        ]);
        self::assertSame(['id', 'name'], array_keys($this->json(self::URL . '/' . $group['id'])));
        $this->client->jsonRequest('DELETE', self::URL . '/' . $group['id']);
        self::assertResponseStatusCodeSame(204);
        $this->client->jsonRequest('GET', self::URL . '/' . $group['id']);
        self::assertResponseStatusCodeSame(404);
        $this->expectLoggedErrors('/BadRequestHttpException/', '/NotFoundHttpException/');
    }

    public function testAFileForAMailingLeavesOutWhoDidNotSayYes(): void
    {
        $this->janAndMia();
        $this->members([]);
        $id = $this->json(self::URL)['_embedded']['hive_contact_groups'][0]['id'];
        foreach ([
            'mailing' => 0,
            'everybody' => 2,
        ] as $purpose => $people) {
            $this->client->request('GET', self::URL . '/' . $id . '/download?for=' . $purpose);
            self::assertResponseIsSuccessful();
            self::assertStringStartsWith('attachment; filename=contacts_group_', (string) $this->client->getResponse()->headers->get('Content-Disposition'));
            self::assertSame($people, substr_count($this->sheet(), '@example.test'), $purpose);
        }
    }

    /**
     * The text in the first sheet of the file that was downloaded.
     */
    private function sheet(): string
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'hive');
        file_put_contents($path, $this->client->getInternalResponse()->getContent());
        $zip = new \ZipArchive();
        self::assertTrue($zip->open($path));
        $text = $zip->getFromName('xl/sharedStrings.xml') . $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        unlink($path);

        return $text;
    }

    /**
     * Jan paid; Mia is known from a form and ordered nothing that was paid.
     */
    private function janAndMia(): void
    {
        $this->checkout();
        $this->place();
        $this->pay('Paid');
        $this->client->getCookieJar()->clear();
        $this->place([
            'email' => 'mia@example.test',
            'first_name' => 'Mia',
        ]);
        $this->people()->people['c2'] = new \Yiggle\Hive\Crm\Application\People\NewPerson('mia@example.test', 'Mia', 'Bakker');
        $open = $this->em->getRepository(Submission::class)->findOneBy([
            'progress.status' => SubmissionStatus::AwaitingPayment,
        ]);
        self::assertInstanceOf(Submission::class, $open);
        $this->em->persist(new \Yiggle\Hive\Crm\Domain\Model\ContactLink($open, 'c2', new \DateTimeImmutable()));
        $this->em->flush();
    }

    /**
     * @param array<string, mixed> $conditions
     *
     * @return list<string>
     */
    private function members(array $conditions): array
    {
        $this->client->jsonRequest('POST', self::URL, [
            'name' => 'Group',
        ] + $conditions);
        self::assertResponseStatusCodeSame(201);
        $id = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR)['id'];
        $people = $this->json('/admin/api/hive/contact-group-people?group=' . $id);
        $ids = array_column($people['_embedded']['hive_contact_group_people'], 'id');
        self::assertCount($people['total'], $ids);
        sort($ids);

        return $ids;
    }
}
