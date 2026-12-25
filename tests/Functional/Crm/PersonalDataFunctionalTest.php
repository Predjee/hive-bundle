<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Crm;

use Symfony\Component\Console\Tester\CommandTester;
use Yiggle\Hive\Crm\Domain\Model\ContactLink;
use Yiggle\Hive\Crm\Domain\Model\MadeContact;
use Yiggle\Hive\Crm\Infrastructure\Console\ForgetContactsCommand;
use Yiggle\Hive\Submission\Domain\Model\Submission;

/**
 * Somebody asks what is known about them, or to be forgotten.
 */
final class PersonalDataFunctionalTest extends CrmFunctionalTestCase
{
    private const string URL = '/admin/api/hive/contacts/c1/personal-data';

    public function testAPersonIsShownAndErasedWithEveryContactOfTheirs(): void
    {
        $this->checkout();
        $this->place();
        $this->pay('Paid');
        $this->client->getCookieJar()->clear();
        $this->place([
            'email' => 'jan@work.example.test',
        ]);
        $this->pay('Paid');
        $this->client->jsonRequest('POST', '/admin/api/hive/contacts/c2/merge', [
            'into' => 'c1',
        ]);

        $data = $this->json(self::URL);
        self::assertSame(['jan@example.test', 'jan@work.example.test'], array_column($data['contacts'], 'email'));
        self::assertCount(2, $data['submissions']);
        self::assertSame('Damrak 1', $data['submissions'][0]['answers']['customer']['billing_street']);
        self::assertStringContainsString('personal-data.json', (string) $this->client->getResponse()->headers->get('Content-Disposition'));

        $this->client->jsonRequest('DELETE', self::URL);
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Everything about this person is erased.', (string) $this->client->getResponse()->getContent());
        self::assertSame([], $this->people()->people);
        $this->em->clear();
        foreach ([ContactLink::class, MadeContact::class] as $kind) {
            self::assertSame(0, $this->em->getRepository($kind)->count([]), $kind);
        }
        foreach ($this->em->getRepository(Submission::class)->findAll() as $kept) {
            self::assertSame([], $kept->getData());
        }
    }

    public function testAContactIsForgottenOnceNothingIsLeftOfIt(): void
    {
        $this->checkout();
        $this->place();
        $this->pay('Paid');
        self::assertStringContainsString('Removed 0', $this->forget(1));
        $this->em->createQuery('UPDATE ' . MadeContact::class . ' made SET made.madeAt = :long')->execute([
            'long' => new \DateTimeImmutable('-13 months'),
        ]);
        self::assertStringContainsString('Removed 0', $this->forget(12), 'What was sent is still there.');
        $this->em->createQuery('DELETE FROM ' . ContactLink::class . ' link')->execute();
        self::assertStringContainsString('Removed 1', $this->forget(12));
        self::assertSame([], $this->people()->people);
        self::assertStringContainsString('Removed 0', $this->forget(12));
    }

    private function forget(int $months): string
    {
        $command = self::getContainer()->get('test.forget_contacts');
        self::assertInstanceOf(ForgetContactsCommand::class, $command);
        $tester = new CommandTester($command);
        $tester->execute([
            '--months' => (string) $months,
        ]);

        return $tester->getDisplay();
    }
}
