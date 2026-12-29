<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shop;

use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Mime\Email;
use Yiggle\Hive\Ordering\Domain\Model\OrderPaymentMethod;
use Yiggle\Hive\Ordering\Domain\Model\OrderState;
use Yiggle\Hive\Payment\Domain\Model\SubmissionPayment;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Submission\Domain\Model\SubmissionStatus;
use Yiggle\Hive\Tests\Support\Shared\FixedEditors;

/**
 * Somebody calls, and an editor orders for them.
 */
final class OrderForCustomerFunctionalTest extends ShopFunctionalTestCase
{
    use OrdersThroughTheCheckout;

    public function testTheCustomerPaysFromALinkInTheirMail(): void
    {
        $this->checkout();
        $this->startOrder();
        $this->fillCart(1);
        $this->toCheckout();
        self::assertSelectorTextContains('.hive-preview-banner', 'For a customer');
        $this->customer(button: 'Save for the customer');
        self::assertAnySelectorTextContains('label', 'With a link to pay');
        $this->order();

        self::assertResponseRedirects();
        $submission = $this->onlySubmission();
        self::assertSame('http://localhost/admin/#/shop/orders?order=' . $submission->getUuid(), $this->payUrl);
        self::assertSame(FixedEditors::EDITOR, $submission->getEnteredBy());
        self::assertSame(SubmissionStatus::AwaitingPayment, $submission->getStatus());
        self::assertSame([], $this->em->getRepository(SubmissionPayment::class)->findAll(), 'No payment starts while the editor is there.');
        $mail = self::getMailerMessage();
        self::assertInstanceOf(Email::class, $mail);
        self::assertSame('You can pay now', $mail->getSubject());
        self::assertSame('jan@example.test', $mail->getTo()[0]->getAddress());
        self::assertSame(1, preg_match('~href="([^"]+/_hive/[a-z]+/pay/[^"]+)"~', (string) $mail->getHtmlBody(), $link));

        $this->client->request('GET', '/admin/api/hive/submissions/' . $submission->getUuid());
        $detail = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('Entered by ' . FixedEditors::EDITOR_NAME, $detail);
        self::assertStringContainsString('_hive\/en\/pay\/', $detail, 'The link is there to send another way.');

        $page = $this->client->request('GET', html_entity_decode($link[1]));
        self::assertResponseIsSuccessful();
        $this->client->submit($page->filter('form')->form(), serverParameters: [
            'HTTP_ORIGIN' => 'http://localhost',
        ]);
        $this->payUrl = (string) $this->client->getResponse()->headers->get('Location');
        $this->pay('Paid');
        self::assertSame(OrderState::Paid, $this->onlyOrder()->getState());
    }

    public function testAnOrderPaidOutsideTheSiteNeedsNoSettingForVisitors(): void
    {
        $this->checkout();
        $this->startOrder();
        $this->fillCart(1);
        $this->toCheckout();
        $this->customer(button: 'Save for the customer');
        $this->step('order', '[finish]', [
            'terms' => '1',
            'fw:payment_method' => 'offline',
        ]);

        $order = $this->onlyOrder();
        self::assertSame(OrderPaymentMethod::Offline, $order->getPaymentMethod());
        self::assertSame(SubmissionStatus::Completed, $order->getSubmission()->getStatus());

        $this->fillCart(1);
        $this->toCheckout();
        self::assertSelectorNotExists('.hive-preview-banner', 'One link is for one order.');
        $this->customer();
        self::assertSelectorNotExists('[name$="[fw:payment_method]"]', 'A visitor gets no choice the shop does not give.');
    }

    public function testNobodyOrdersForACustomerWithoutALinkFromTheAdmin(): void
    {
        $this->checkout();

        $this->client->catchExceptions(false);

        $this->expectException(NotFoundHttpException::class);
        $this->client->request('GET', '/_hive/en/order-for-customer');
    }

    private function startOrder(): void
    {
        $this->client->request('GET', '/admin/api/hive/shop/orders');
        self::assertResponseIsSuccessful();
        $this->client->request('GET', '/admin/api/hive/forms/' . $this->answer()['checkout'] . '/entry-link');
        self::assertResponseIsSuccessful();
        $this->client->request('GET', $this->answer()['url']);
        self::assertResponseRedirects('/_hive/en/order-for-customer');
        $this->client->followRedirect();
        self::assertResponseRedirects('/_hive/en/catalog/search');
    }

    /**
     * @return array<string, string>
     */
    private function answer(): array
    {
        return json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
    }

    private function onlySubmission(): Submission
    {
        $this->em->clear();
        $submissions = $this->em->getRepository(Submission::class)->findAll();
        self::assertCount(1, $submissions);

        return $submissions[0];
    }
}
