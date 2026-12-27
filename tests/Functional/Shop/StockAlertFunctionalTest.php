<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shop;

use Symfony\Component\Mime\Email;
use Yiggle\Hive\Shop\Application\Customer\KeptForBuyerInterface;
use Yiggle\Hive\Shop\Application\Stock\StockAlerts;
use Yiggle\Hive\Shop\Domain\Model\StockAlert;

/**
 * Sold out today, one mail when it is back.
 */
final class StockAlertFunctionalTest extends ShopFunctionalTestCase
{
    use OrdersThroughTheCheckout;

    private const string ADDRESS = '/_hive/en/stock-alert';

    public function testWhoAskedGetsOneMailWhenItIsBack(): void
    {
        $this->soldOut();
        $this->ask('Ann@example.test');
        self::assertSelectorTextContains('#hive-stock-alert [role=status]', 'We will mail Ann@example.test once');
        $this->ask('ann@example.test');
        self::assertCount(1, $this->waiting(), 'Asking twice is one mail.');

        $this->alerts()->tellAll();
        self::assertCount(1, $this->waiting(), 'Nothing came back yet.');

        $this->stock(3);
        $this->alerts()->tell($this->shirt->getId(), $this->small);
        $mail = self::getMailerMessage();
        self::assertInstanceOf(Email::class, $mail);
        self::assertEmailAddressContains($mail, 'To', 'ann@example.test');
        self::assertSame('Classic · S is back', $mail->getSubject());
        self::assertStringContainsString('http://localhost/', (string) $mail->getTextBody());
        self::assertSame([], $this->waiting(), 'The address is forgotten with the mail.');
    }

    public function testTheShopSeesWhatPeopleWaitFor(): void
    {
        $this->soldOut();
        $this->ask('ann@example.test');
        $this->ask('jan@example.test');

        $this->client->request('GET', '/admin/api/hive/shop/wanted-items?locale=en');

        self::assertResponseIsSuccessful();
        $rows = json_decode((string) $this->client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR)['_embedded']['hive_shop_wanted'];
        self::assertCount(1, $rows);
        self::assertSame([$this->shirt->getId(), '2 waiting'], [$rows[0]['opens'], $rows[0]['badges'][0]['text']]);
        self::assertStringContainsString('Classic', $rows[0]['label']);
    }

    public function testAWrongAddressAndSomethingInStockAreSaid(): void
    {
        $this->soldOut();
        $this->ask('ann');
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('[role=alert]', 'This is no email address');

        $this->stock(1);
        $this->client->request('POST', self::ADDRESS, [
            'product' => $this->shirt->getId(),
            'item' => $this->small,
            'email' => 'ann@example.test',
        ]);
        self::assertSelectorTextContains('[role=status]', 'can be ordered again');
        self::assertSame([], $this->waiting());
        $this->open($this->small);
        self::assertSelectorNotExists('#hive-stock-alert');
    }

    public function testWhatIsKeptIsSeenAndErased(): void
    {
        $this->soldOut();
        $this->ask('ann@example.test');
        $kept = self::getContainer()->get(KeptForBuyerInterface::class);
        self::assertInstanceOf(KeptForBuyerInterface::class, $kept);

        self::assertSame('ann@example.test', $kept->export([], ['Ann@example.test'])['stockAlerts'][0]['email'] ?? null);
        $kept->erase([], ['Ann@example.test']);
        self::assertSame([], $this->waiting());
    }

    private function soldOut(): void
    {
        $this->client->disableReboot();
        $this->checkout();
        $this->stock(0);
        $this->open($this->small);
    }

    private function ask(string $email): void
    {
        $this->open($this->small);
        $this->client->submitForm('Mail me', [
            'email' => $email,
        ]);
    }

    private function alerts(): StockAlerts
    {
        $alerts = self::getContainer()->get(StockAlerts::class);
        self::assertInstanceOf(StockAlerts::class, $alerts);

        return $alerts;
    }

    /**
     * @return list<StockAlert>
     */
    private function waiting(): array
    {
        $this->em->clear();

        return array_values($this->em->getRepository(StockAlert::class)->findAll());
    }
}
