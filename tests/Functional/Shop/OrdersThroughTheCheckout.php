<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shop;

use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Catalog\Domain\Model\Stock;
use Yiggle\Hive\Catalog\Domain\Model\Variant;
use Yiggle\Hive\Form\Application\Admin\Structure\FormKindStarter;
use Yiggle\Hive\Form\Domain\Mail\AdminMailMode;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Form\Domain\Model\SubmissionSettings;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Model\ShopSettings;
use Yiggle\Hive\Payment\Domain\Model\FormPaymentSettings;
use Yiggle\Hive\Payment\Domain\Model\PaymentMode;
use Yiggle\Hive\Payment\Domain\Model\PaymentSettings;
use Yiggle\Hive\Payment\Infrastructure\Fake\FakePaymentProvider;
use Yiggle\Hive\Shop\Application\Checkout\CheckoutFormKind;
use Yiggle\Hive\Shop\Domain\Model\Cart;

/**
 * A visitor who buys the small shirt of 20 euro through a new checkout.
 *
 * @phpstan-require-extends ShopFunctionalTestCase
 */
trait OrdersThroughTheCheckout
{
    private const array CUSTOMER = [
        'first_name' => 'Jan',
        'last_name' => 'Bakker',
        'email' => 'jan@example.test',
        'billing_street' => 'Damrak 1',
        'billing_postal_code' => '1012 AB',
        'billing_city' => 'Amsterdam',
    ];

    private string $small;

    private string $payUrl = '';

    protected function setUp(): void
    {
        parent::setUp();
        $this->client->disableReboot();
        // Another visitor each time: limits outlive a test.
        $this->client->setServerParameter('REMOTE_ADDR', \sprintf('2001:db8:%x:%x::1', random_int(0, 0xFFFF), random_int(0, 0xFFFF)));
        $this->small = $this->shirt->getVariants()[0]->getId();
        $this->price($this->shirt->getId(), 2000);
        $this->em->persist(new ShopSettings());
        $this->em->flush();
    }

    protected function checkout(?PaymentSettings $payment = null): void
    {
        $kind = self::getContainer()->get('test.checkout_form_kind');
        self::assertInstanceOf(CheckoutFormKind::class, $kind);
        $starter = self::getContainer()->get('test.form_kind_starter');
        self::assertInstanceOf(FormKindStarter::class, $starter);
        $form = new Form('checkout', CheckoutFormKind::KEY);
        $form->rename('Checkout');
        $form->changeSubmissionSettings(new SubmissionSettings('en'));
        foreach ($kind->requiredSteps() as $position => $required) {
            $form->formSteps()->add(new Step($required->key, kindStep: $required->key)->retitle($required->title)->placeAt($position));
        }
        $starter->fill($form, $kind);
        $mail = $form->getMailSettings();
        self::assertSame('email', $mail->customerMail()->toField());
        $form->changeMailSettings($mail->withAdminMail($mail->adminMail()->withMode(AdminMailMode::None))->withCustomerMail($mail->customerMail()->withDisabled(true))->withFromEmail('shop@example.test'));
        $this->em->persist($form);
        $this->em->persist(new FormPaymentSettings($form, $payment ?? new PaymentSettings(PaymentMode::Online, FakePaymentProvider::ALIAS)));
        $this->em->flush();
        $this->em->clear();
    }

    protected function paidOrder(int $units, ?string $delivery = null): Order
    {
        $known = array_map(static fn (Order $order): string => $order->getId(), $this->em->getRepository(Order::class)->findAll());
        $this->fillCart($units);
        $this->toCheckout();
        $this->customer();
        $this->order($delivery);
        $this->pay('Paid');
        $this->em->clear();
        $order = array_find($this->em->getRepository(Order::class)->findAll(), static fn (Order $order): bool => ! \in_array($order->getId(), $known, true));
        self::assertInstanceOf(Order::class, $order);

        return $order;
    }

    protected function stock(int $units): void
    {
        $stock = $this->em->find(Stock::class, $this->small);
        $stock?->recount($units);
        $variant = $this->em->find(Variant::class, $this->small);
        self::assertInstanceOf(Variant::class, $variant);
        $this->em->persist($stock ?? Stock::count($variant->getProduct(), $variant, $units));
        $this->em->flush();
    }

    protected function fillCart(int $units): void
    {
        $this->client->request('POST', '/_hive/en/cart/add', [
            'product' => $this->shirt->getId(),
            'item' => $this->small,
            'units' => (string) $units,
        ]);
        $this->client->followRedirect();
    }

    protected function toCheckout(): void
    {
        $this->client->submitForm('Checkout');
        self::assertResponseRedirects();
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
    }

    /**
     * @param array<string, string> $more
     */
    protected function customer(array $more = [], string $button = 'Order and pay'): void
    {
        $this->step('customer', '[next]', $more + self::CUSTOMER);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('button[name$="[finish]"]', $button);
    }

    protected function order(?string $delivery = null): void
    {
        $this->step('order', '[finish]', [
            'terms' => '1',
        ] + ($delivery === null ? [] : [
            'delivery' => $delivery,
        ]));
        $this->payUrl = (string) $this->client->getResponse()->headers->get('Location');
    }

    /**
     * @param array<string, string> $answers
     */
    protected function step(string $step, string $button, array $answers, string $form = 'checkout'): void
    {
        $posted = $this->client->getCrawler()->filter('button[name$="' . $button . '"]')->form();
        $values = $posted->getPhpValues();
        self::assertIsArray($values['hive_flow']);
        $values['hive_flow'][$step] = [...(\is_array($values['hive_flow'][$step] ?? null) ? $values['hive_flow'][$step] : []), ...$answers];
        $this->client->request('POST', '/_hive/form/' . $form, $values);
    }

    protected function pay(string $outcome): void
    {
        $crawler = $this->client->request('GET', $this->payUrl);
        self::assertResponseIsSuccessful();
        $this->client->submit($crawler->selectButton($outcome)->form());
        self::assertResponseStatusCodeSame(303);
        $this->client->followRedirect();
    }

    /**
     * What is dispatched from now on.
     *
     * @template T of object
     *
     * @param class-string<T> $event
     * @return \ArrayObject<int, T>
     */
    protected function eventsOf(string $event): \ArrayObject
    {
        /** @var \ArrayObject<int, T> $dispatched */
        $dispatched = new \ArrayObject();
        $dispatcher = self::getContainer()->get('event_dispatcher');
        self::assertInstanceOf(EventDispatcherInterface::class, $dispatcher);
        $dispatcher->addListener($event, static function (object $told) use ($event, $dispatched): void {
            if ($told instanceof $event) {
                $dispatched[] = $told;
            }
        });

        return $dispatched;
    }

    protected function onlyOrder(): Order
    {
        $this->em->clear();
        $orders = $this->em->getRepository(Order::class)->findAll();
        self::assertCount(1, $orders);

        return $orders[0];
    }

    protected function cartOf(): Cart
    {
        $this->em->clear();
        $cart = $this->em->getRepository(Cart::class)->findOneBy([]);
        self::assertInstanceOf(Cart::class, $cart);

        return $cart;
    }

    /**
     * @return list<string>
     */
    protected function offered(): array
    {
        return array_values($this->client->getCrawler()->filter('input[type="radio"][name$="[delivery]"]')->each(static fn (Crawler $input): string => trim($input->closest('label')?->text() ?? $input->ancestors()->first()->text())));
    }
}
