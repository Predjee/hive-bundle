<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shop;

use Twig\Environment;
use Yiggle\Hive\Ordering\Application\Refund\OrderRefunds;
use Yiggle\Hive\Ordering\Domain\Model\OrderState;
use Yiggle\Hive\Payment\Domain\Model\SubmissionPayment;
use Yiggle\Hive\Shared\Application\Money\MoneyFormatter;
use Yiggle\Hive\Shared\Domain\Money\Money;
use Yiggle\Hive\Shop\Application\GiftCard\Message\IssueGiftCards;
use Yiggle\Hive\Shop\Application\GiftCard\MessageHandler\IssueGiftCardsHandler;
use Yiggle\Hive\Shop\Domain\Model\GiftCard;
use Yiggle\Hive\Shop\Domain\Model\Terms;

/**
 * A shirt costs 20 euro.
 */
final class GiftCardFunctionalTest extends ShopFunctionalTestCase
{
    use OrdersThroughTheCheckout;

    public function testItPaysAPartAndARefundComesBackOnIt(): void
    {
        $id = $this->card(1500);
        $this->checkout();
        $this->fillCart(1);
        $this->useCard($id);
        self::assertSelectorTextContains('.hive-cart__summary, .hive-shop-cart', 'pays €15.00');
        $this->toCheckout();
        $this->customer();
        self::assertStringContainsString('Your gift card pays €15.00. You pay €5.00 now.', $this->client->getCrawler()->text());
        $this->order();
        self::assertSame(0, $this->balance($id), 'Kept for the order while it is being paid.');
        self::assertSame(500, $this->payment()->getAmountMinor());
        $this->client->request('GET', $this->payUrl);
        self::assertSelectorTextContains('main', '€5.00');
        $this->pay('Paid');
        $twig = self::getContainer()->get('twig');
        self::assertInstanceOf(Environment::class, $twig);
        self::assertStringContainsString('paid €15.00 of it. There is €0.00 left', $twig->render('@YiggleHive/shop/mail/_paid_with_card.txt.twig', [
            'giftCard' => $this->find($id),
            'giftCardPaid' => 1500,
        ]));

        $order = $this->onlyOrder();
        self::assertSame([OrderState::Paid, 2000], [$order->getState(), $order->getTotal()->minor]);

        $pane = function (): string {
            $this->client->request('GET', '/admin/api/hive/submissions/' . $this->onlyOrder()->getSubmission()->getUuid());

            return (string) $this->client->getResponse()->getContent();
        };
        self::assertStringNotContainsString('blocked or has ended', $pane());
        $this->find($id)->block(true);
        $this->em->flush();
        self::assertStringContainsString('blocked or has ended', $pane(), 'What goes back on it could not be spent.');

        $refunds = self::getContainer()->get('test.order_refunds');
        self::assertInstanceOf(OrderRefunds::class, $refunds);
        self::assertSame(0, $this->balance($id));
        $refunds->refund($this->onlyOrder(), null, 'all of it');
        self::assertSame(OrderState::Refunded, $this->onlyOrder()->getState());
        self::assertSame('€15.00', (new MoneyFormatter())->format($this->balance($id), 'EUR', 'en'));
    }

    public function testItPaysAllOfItWithoutAPaymentAndKeepsTheRest(): void
    {
        $id = $this->card(5000);
        $this->checkout();
        $this->fillCart(1);
        $this->useCard($id);
        $this->toCheckout();
        $this->customer();
        $this->order();

        self::assertStringNotContainsString('/_hive/fake-payment', $this->payUrl);
        $this->client->request('GET', $this->payUrl);
        $this->client->followRedirect();
        self::assertStringContainsString('paid €20.00 of it. There is €30.00 left', $this->client->getCrawler()->text());
        self::assertSame(OrderState::Paid, $this->onlyOrder()->getState());
        self::assertSame(3000, $this->balance($id));
    }

    public function testAPaymentThatFailsGivesTheCardItsMoneyBack(): void
    {
        $id = $this->card(1500);
        $this->checkout();
        $this->fillCart(1);
        $this->useCard($id);
        $this->toCheckout();
        $this->customer();
        $this->order();
        $this->pay('Cancelled');

        self::assertSame(1500, $this->balance($id));
    }

    public function testACardThatCannotPayAnyMoreLeavesTheCartAndSaysSo(): void
    {
        $id = $this->card(1500);
        $this->checkout();
        $this->fillCart(1);
        $this->useCard($id);
        $this->toCheckout();
        $this->customer();
        $this->find($id)->block(true);
        $this->em->flush();
        $this->order();
        self::assertStringContainsString('We took it off your cart', $this->client->getCrawler()->text());
        self::assertCount(0, $this->em->getRepository(SubmissionPayment::class)->findAll());

        $this->order();
        self::assertSame(2000, $this->payment()->getAmountMinor());
    }

    public function testAWrongCodeSaysSo(): void
    {
        $this->card(1500);
        $this->checkout();
        $this->fillCart(1);
        $this->client->submitForm('Use it', [
            'gift_card' => 'AAAA-BBBB-CCCC-DDDD',
        ]);
        $this->client->followRedirect();

        self::assertStringContainsString('This is no gift card', $this->client->getCrawler()->text());
    }

    public function testWhoBuysOneGetsItsCodeOnce(): void
    {
        $terms = new Terms($this->shirt->getId(), $this->shirt->getId());
        $terms->sellAsGiftCard(true);
        $this->em->persist($terms);
        $this->em->flush();
        $this->checkout();
        $this->fillCart(2);
        $this->toCheckout();
        $this->customer();
        $this->order();
        $this->pay('Paid');
        $issue = self::getContainer()->get('test.issue_gift_cards');
        self::assertInstanceOf(IssueGiftCardsHandler::class, $issue);
        $message = new IssueGiftCards($this->onlyOrder()->getSubmission()->getUuid());
        $issue($message);
        $issue($message);

        $cards = $this->em->getRepository(GiftCard::class)->findAll();
        self::assertCount(2, $cards);
        self::assertSame([2000, 'jan@example.test', true], [$cards[0]->getBalance()->minor, $cards[0]->getEmail(), $cards[0]->isMailed()]);
        self::assertMatchesRegularExpression('/^([2-9A-HJ-NP-Z]{4}-){3}[2-9A-HJ-NP-Z]{4}$/', $cards[0]->getCode());

        // The address was wrong, so somebody else may have the code.
        [$old, $id] = [$cards[0]->getCode(), $cards[0]->getId()];
        $url = '/admin/api/hive/submissions/' . $message->submissionUuid . '/answers';
        $this->client->request('GET', $url);
        /** @var array{email: string} $asked */
        $asked = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        $this->client->jsonRequest('POST', $url, [
            'answers' => [
                $asked['email'] => 'jan.bakker@example.test',
            ],
        ]);
        self::assertResponseIsSuccessful();
        $issue = self::getContainer()->get('test.issue_gift_cards');
        self::assertInstanceOf(IssueGiftCardsHandler::class, $issue);
        $issue($message);
        $card = $this->find($id);
        self::assertSame(['jan.bakker@example.test', true], [$card->getEmail(), $card->isMailed()]);
        self::assertNotSame($old, $card->getCode());
        self::assertCount(2, $this->em->getRepository(GiftCard::class)->findAll());
    }

    public function testARefundOfOneCardStopsThatOne(): void
    {
        $terms = new Terms($this->shirt->getId(), $this->shirt->getId());
        $terms->sellAsGiftCard(true);
        $this->em->persist($terms);
        $this->em->flush();
        $this->checkout();
        $this->fillCart(2);
        $this->toCheckout();
        $this->customer();
        $this->order();
        $this->pay('Paid');
        $uuid = $this->onlyOrder()->getSubmission()->getUuid();
        $issue = self::getContainer()->get('test.issue_gift_cards');
        self::assertInstanceOf(IssueGiftCardsHandler::class, $issue);
        $issue(new IssueGiftCards($uuid));
        $spent = $this->em->getRepository(GiftCard::class)->findAll()[0];
        $spent->hold('another-order', new Money(500, 'EUR'), new \DateTimeImmutable());
        $spent->settle('another-order', new \DateTimeImmutable());
        $this->em->flush();

        $url = '/admin/api/hive/submissions/' . $uuid;
        $this->client->request('GET', $url);
        self::assertStringContainsString('is spent. Refund that card', (string) $this->client->getResponse()->getContent());
        $this->client->jsonRequest('POST', $url . '/refund', [
            'quantities' => [1],
            'idempotencyKey' => 'one-of-them',
        ]);
        self::assertResponseIsSuccessful();
        self::assertFalse($this->find($spent->getId())->isBlocked(), 'The one nobody used stops.');
        self::assertCount(1, array_filter($this->em->getRepository(GiftCard::class)->findAll(), static fn (GiftCard $card): bool => $card->isBlocked()));
    }

    public function testAnEditorMakesOneAndSeesWhatIsLeft(): void
    {
        $this->client->jsonRequest('POST', '/admin/api/hive/shop/gift-cards', [
            'amount' => '25.00',
            'note' => 'For the raffle',
            'email' => 'win@example.test',
            'validUntil' => null,
            'blocked' => null,
        ]);
        self::assertResponseStatusCodeSame(201);
        $made = (array) json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertSame(['25.00', 'For the raffle', false], [$made['amount'], $made['note'], $made['blocked']]);

        self::assertStringContainsString('For win@example.test', (string) $made['history']);

        $this->client->jsonRequest('PUT', '/admin/api/hive/shop/gift-cards/' . $made['id'], [
            'note' => 'Lost',
            'blocked' => true,
        ]);
        self::assertResponseIsSuccessful();
        $this->client->jsonRequest('GET', '/admin/api/hive/shop/gift-cards');
        self::assertStringContainsString('Blocked', (string) $this->client->getResponse()->getContent());
    }

    private function card(int $minor): string
    {
        $card = new GiftCard(new Money($minor, 'EUR'), new \DateTimeImmutable());
        $this->em->persist($card);
        $this->em->flush();

        return $card->getId();
    }

    private function useCard(string $id): void
    {
        $this->client->submitForm('Use it', [
            'gift_card' => mb_strtolower(str_replace('-', ' ', $this->find($id)->getCode())),
        ]);
        $this->client->followRedirect();
    }

    private function balance(string $id): int
    {
        return $this->find($id)->getBalance()->minor;
    }

    private function find(string $id): GiftCard
    {
        $this->em->clear();
        $card = $this->em->find(GiftCard::class, $id);
        self::assertInstanceOf(GiftCard::class, $card);

        return $card;
    }

    private function payment(): SubmissionPayment
    {
        return $this->em->getRepository(SubmissionPayment::class)->findAll()[0];
    }
}
