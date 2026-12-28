<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shop;

use Symfony\Component\Mime\Email;
use Yiggle\Hive\Shop\Application\Cart\Later\CartLink;
use Yiggle\Hive\Shop\Application\Cart\Later\CartMailerInterface;
use Yiggle\Hive\Shop\Application\Cart\Later\CartReminders;
use Yiggle\Hive\Shop\Application\Customer\MailableBuyer;
use Yiggle\Hive\Shop\Application\Customer\MailableBuyersInterface;
use Yiggle\Hive\Shop\Domain\Model\Cart;
use Yiggle\Hive\Shop\Domain\Repository\CartRepositoryInterface;

/**
 * Filled on a phone, ordered on a laptop.
 */
final class CartForLaterFunctionalTest extends ShopFunctionalTestCase
{
    use OrdersThroughTheCheckout;

    public function testTheLinkOpensTheCartInAnotherBrowser(): void
    {
        $this->checkout();
        $this->fillCart(2);
        $this->client->submitForm('Mail me the cart', [
            'email' => 'ann',
        ]);
        $this->client->followRedirect();
        self::assertSelectorTextContains('.hive-shop-notice', 'This is no email address');
        $this->client->submitForm('Mail me the cart', [
            'email' => 'ann@example.test',
        ]);
        $mail = self::getMailerMessage();
        self::assertInstanceOf(Email::class, $mail);
        self::assertStringContainsString('2 × Classic · S', (string) $mail->getTextBody());
        self::assertFalse($mail->getHeaders()->has('List-Unsubscribe'), 'Somebody asked for it.');
        self::assertSame(1, preg_match('#http://localhost(/\S+/cart/open/\S+)#', (string) $mail->getTextBody(), $link));

        $this->client->getCookieJar()->clear();
        foreach ([1, 2] as $time) {
            $this->client->request('GET', $link[1]);
            $this->client->followRedirect();
            self::assertSelectorTextContains('.hive-shop-notice', 'Here is your cart again');
            self::assertInputValueSame('units[' . $this->small . ']', '2', 'Time ' . $time);
        }

        $this->client->getCookieJar()->clear();
        $this->client->request('GET', preg_replace('/[0-9a-f]{12}\?/', '000000000000?', $link[1]) ?? '');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.hive-shop-notice', 'no longer works');
        self::assertSelectorExists('.hive-catalog-empty');
    }

    public function testWhoAgreedIsRemindedOnce(): void
    {
        $this->checkout();
        $this->fillCart(1);
        $cart = $this->em->getRepository(Cart::class)->findAll()[0];
        $cart->belongsTo('contact-1', 'en', 'https://shop.example.test');
        $cart->used(new \DateTimeImmutable('-5 hours'));
        $this->em->flush();

        self::assertSame(0, $this->reminders(0)->remind(), 'Off unless a shop switches it on.');
        self::assertSame(0, $this->reminders(6)->remind(), 'Not yet.');

        $onTheLaptop = new Cart('laptop', new \DateTimeImmutable('-1 hour'));
        $onTheLaptop->belongsTo('contact-1', 'en', 'https://shop.example.test');
        $this->em->persist($onTheLaptop);
        $this->em->flush();
        self::assertSame(0, $this->reminders(4)->remind(), 'Ordered on the laptop since.');
        $this->em->remove($onTheLaptop);
        $this->em->flush();

        self::assertSame(1, $this->reminders(4)->remind());
        $mail = self::getMailerMessage();
        self::assertInstanceOf(Email::class, $mail);
        self::assertSame('You left something in your cart', $mail->getSubject());
        self::assertSame('<https://shop.example.test/stop>', $mail->getHeaders()->get('List-Unsubscribe')?->getBodyAsString());
        self::assertStringContainsString('https://shop.example.test/_hive/en/cart/open/', (string) $mail->getTextBody());
        self::assertSame(0, $this->reminders(4)->remind());
    }

    private function reminders(int $hours): CartReminders
    {
        $services = array_map(static function (string $id): object {
            $service = self::getContainer()->get($id);
            self::assertInstanceOf($id, $service);

            return $service;
        }, [CartRepositoryInterface::class, CartLink::class, CartMailerInterface::class]);
        $buyers = self::createStub(MailableBuyersInterface::class);
        $buyers->method('find')->willReturn(new MailableBuyer('jan@example.test', 'https://shop.example.test/stop'));

        return new CartReminders(...$services, buyers: $buyers, clock: new \Symfony\Component\Clock\NativeClock(), hours: $hours);
    }
}
