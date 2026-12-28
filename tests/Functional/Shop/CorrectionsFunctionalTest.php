<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shop;

use Symfony\Component\Mime\Email;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Submission\Infrastructure\Doctrine\SubmissionPurger;

/**
 * A customer calls: the house number is wrong, or no mail ever came.
 */
final class CorrectionsFunctionalTest extends ShopFunctionalTestCase
{
    use OrdersThroughTheCheckout;

    public function testAWrongAddressIsCorrectedUntilTheOrderIsSent(): void
    {
        $uuid = $this->placePaid();
        $address = '/admin/api/hive/shop/orders/' . $uuid . '/address';
        self::assertStringContainsString('Correct the address', $this->pane($uuid));

        $this->client->request('GET', $address);
        self::assertSame([
            'name' => 'Jan Bakker',
            'street' => 'Damrak 1',
            'postalCode' => '1012 AB',
            'city' => 'Amsterdam',
            'country' => null,
        ], $this->answer());

        $new = [
            'name' => 'Jan Bakker',
            'street' => ' Damrak 11 ',
            'postalCode' => '1012 AC',
            'city' => 'Amsterdam',
        ];
        $this->client->jsonRequest('POST', $address, [
            'city' => ' ',
        ] + $new);
        self::assertResponseStatusCodeSame(422);
        self::assertSame('Fill in the name, street, postcode and city.', $this->answer()['message']);

        $this->client->jsonRequest('POST', $address, $new);
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('To send to Jan Bakker, Damrak 11, 1012 AC Amsterdam', $this->pane($uuid));
        $this->em->clear();
        $order = $this->em->getRepository(Order::class)->findOneBy([]);
        self::assertSame(['Damrak 1', null], [$order?->getBilling()->street, $order?->getDeliveryAddress()?->country], 'It was invoiced to the address that was given.');

        $this->client->jsonRequest('POST', '/admin/api/hive/shop/orders/' . $uuid . '/sent');
        self::assertResponseIsSuccessful();
        self::assertStringNotContainsString('Correct the address', $this->pane($uuid));
        $this->client->jsonRequest('POST', $address, $new);
        self::assertResponseStatusCodeSame(422);
    }

    public function testAMistypedEmailIsCorrectedAndMailedAgain(): void
    {
        $uuid = $this->placePaid();
        $email = '/admin/api/hive/submissions/' . $uuid . '/email';
        $this->client->request('GET', $email);
        self::assertSame([
            'email' => 'jan@example.test',
            'finished' => true,
        ], $this->answer());

        $this->client->jsonRequest('POST', $email, [
            'email' => 'jan@example',
            'resend' => true,
        ]);
        self::assertResponseStatusCodeSame(422);
        self::assertSame('This is not a complete email address.', $this->answer()['message']);

        $this->client->jsonRequest('POST', $email, [
            'email' => 'jan.bakker@example.test',
            'resend' => true,
        ]);

        self::assertResponseIsSuccessful();
        self::assertSame('The email address is corrected and the confirmation is sent again.', $this->answer()['message']);
        $to = array_map(static fn (\Symfony\Component\Mime\RawMessage $message): string => $message instanceof Email ? $message->getTo()[0]->getAddress() : '', self::getMailerMessages());
        self::assertContains('jan.bakker@example.test', $to);
        self::assertNotContains('jan@example.test', $to);

        $this->em->clear();
        self::assertStringContainsString('jan.bakker@example.test', (string) $this->em->find(Submission::class, $uuid)?->getSearchText(), 'The inbox finds the new address.');
    }

    public function testWhatWasPaidStaysForTheBooksWithoutAnswers(): void
    {
        $paid = $this->placePaid();
        $this->fillCart(1);
        $this->toCheckout();
        $this->customer();
        $this->order();
        $this->em->getConnection()->executeStatement('UPDATE hive_submission SET created_at = ?', ['2025-01-02 10:00:00']);
        $this->em->clear();

        $purger = self::getContainer()->get('test.submission_purger');
        self::assertInstanceOf(SubmissionPurger::class, $purger);
        self::assertSame([
            'deleted' => 1,
            'anonymized' => 1,
        ], $purger->purgeExpired(false));

        $this->em->clear();
        $order = $this->em->getRepository(Order::class)->findOneBy([]);
        self::assertSame([$paid, [], 2000], [$order?->getSubmission()->getUuid(), $order?->getSubmission()->getData(), $order?->getTotal()->minor]);
    }

    private function placePaid(): string
    {
        $this->checkout();
        $this->fillCart(1);
        $this->toCheckout();
        $this->customer();
        $this->order();
        $this->pay('Paid');

        return $this->em->getRepository(Submission::class)->findOneBy([])?->getUuid() ?? self::fail('No order.');
    }

    private function pane(string $uuid): string
    {
        $this->client->request('GET', '/admin/api/hive/submissions/' . $uuid);
        self::assertResponseIsSuccessful();

        return json_encode($this->answer(), \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE);
    }

    /**
     * @return array<mixed>
     */
    private function answer(): array
    {
        $answer = json_decode((string) $this->client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($answer);

        return $answer;
    }
}
