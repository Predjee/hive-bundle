<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shop;

use Symfony\Component\Mailer\Event\SentMessageEvent;
use Yiggle\Hive\Form\Application\Admin\Structure\FormKindStarter;
use Yiggle\Hive\Form\Domain\Mail\AdminMailMode;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Form\Domain\Model\SubmissionSettings;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Shop\Application\Withdrawal\WithdrawalFormKind;
use Yiggle\Hive\Shop\Domain\Event\OrderWithdrawnEvent;
use Yiggle\Hive\Shop\Domain\Model\Terms;
use Yiggle\Hive\Shop\Domain\Model\Withdrawal;
use Yiggle\Hive\Shop\Domain\WithdrawalRight;
use Yiggle\Hive\Submission\Domain\Model\Submission;

/**
 * A customer without an account who withdraws from an order, and the editor who settles it.
 */
final class WithdrawalFunctionalTest extends ShopFunctionalTestCase
{
    use OrdersThroughTheCheckout;

    private const string API = '/admin/api/hive/';

    public function testAWithdrawalIsConfirmedByMailAndWaitsOnTheOrderUntilItIsSettled(): void
    {
        $order = $this->paidOrder();
        $this->withdrawal();
        $this->em->persist($this->excluded());
        $this->em->flush();

        $told = $this->eventsOf(OrderWithdrawnEvent::class);
        $mails = $this->eventsOf(SentMessageEvent::class);

        // In another case and without the dash, as people type it.
        $this->withdraw(strtolower(str_replace('-', '', $order->getSubmission()->getReference())), 'Jan@example.test', 'Only the shirt');
        self::assertCount(1, $mails);
        $mail = $mails[0]?->getMessage()->getOriginalMessage();
        self::assertNotNull($mail);
        self::assertEmailAddressContains($mail, 'To', 'Jan@example.test');
        self::assertEmailHtmlBodyContains($mail, 'We received this withdrawal on ' . new \DateTimeImmutable()->format('F j, Y'));
        self::assertEmailHtmlBodyContains($mail, 'Only the shirt');

        $uuid = $order->getSubmission()->getUuid();
        self::assertCount(1, $told);
        self::assertSame($uuid, $told[0]?->order->getSubmission()->getUuid());
        self::assertTrue($this->load('shop/orders?chip=to_do')['_embedded']['hive_shop_orders'][0]['withdrawn']);
        $detail = json_encode($this->load('submissions/' . $uuid), \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES);
        self::assertStringContainsString('The customer withdrew from this purchase on', $detail);
        self::assertStringContainsString('Only the shirt', $detail);
        self::assertStringContainsString('Not to withdraw from: Classic', $detail);

        $this->client->jsonRequest('POST', self::API . 'shop/orders/' . $uuid . '/settle-withdrawal');
        self::assertResponseIsSuccessful();
        self::assertFalse($this->load('shop/orders?chip=all')['_embedded']['hive_shop_orders'][0]['withdrawn']);
        self::assertStringNotContainsString('settle_withdrawal', json_encode($this->load('submissions/' . $uuid), \JSON_THROW_ON_ERROR));
    }

    public function testAWithdrawalStaysUntilTheMoneyWentBack(): void
    {
        $order = $this->paidOrder();
        $this->withdrawal();
        $this->withdraw($order->getSubmission()->getReference(), 'jan@example.test');
        $submission = self::API . 'submissions/' . $order->getSubmission()->getUuid();

        $this->client->jsonRequest('POST', $submission . '/cancel');
        self::assertResponseIsSuccessful();
        self::assertCount(1, $this->load('shop/orders?chip=to_do')['_embedded']['hive_shop_orders'], 'Cancelling refunds nothing.');

        $this->client->jsonRequest('POST', $submission . '/refund', [
            'idempotencyKey' => '0190f3a4-0000-7000-8000-000000000001',
        ]);
        self::assertResponseIsSuccessful();
        self::assertSame([], $this->load('shop/orders?chip=to_do')['_embedded']['hive_shop_orders']);
        self::assertFalse($this->load('shop/orders?chip=all')['_embedded']['hive_shop_orders'][0]['withdrawn']);
    }

    public function testAnUnknownOrderGetsTheSameAnswerAndStaysForTheEditorToLookUp(): void
    {
        $order = $this->paidOrder();
        $this->withdrawal();

        $known = $this->withdraw($order->getSubmission()->getReference(), 'jan@example.test');
        foreach ([['2345-6789', 'jan@example.test'], [$order->getSubmission()->getReference(), 'somebody@example.test']] as [$reference, $email]) {
            $this->client->getCookieJar()->clear();
            self::assertSame($known, str_replace([$reference, $email], [$order->getSubmission()->getReference(), 'jan@example.test'], $this->withdraw($reference, $email)), 'Only what was typed differs.');
        }

        $this->em->clear();
        $matched = $this->em->getRepository(Withdrawal::class)->findAll();
        self::assertCount(1, $matched);
        $unmatched = array_values(array_filter($this->em->getRepository(Submission::class)->findBy([
            'form' => 'withdrawal',
        ]), static fn (Submission $submission): bool => $submission !== $matched[0]->getSubmission()));
        self::assertCount(2, $unmatched);
        self::assertContains('submissions', WithdrawalFormKind::TABS, 'Where the editor finds it.');
        self::assertStringContainsString('No order has this number', json_encode($this->load('submissions/' . $unmatched[0]->getUuid()), \JSON_THROW_ON_ERROR));
    }

    public function testTheLinkIsOnTheCartAndOnlyWhileAFormIsOnline(): void
    {
        $this->client->request('GET', '/_hive/en/withdraw');
        self::assertResponseStatusCodeSame(404);
        $this->expectLoggedErrors('/NotFoundHttpException/');
        $this->client->request('GET', '/_hive/en/cart');
        self::assertSelectorNotExists('.hive-withdrawal-link');

        $this->withdrawal();
        $this->client->request('GET', '/_hive/en/cart');
        self::assertSelectorTextContains('.hive-withdrawal-link', 'Withdraw from contract here');
        $this->client->clickLink('Withdraw from contract here');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Withdraw from your purchase');
    }

    private function paidOrder(): Order
    {
        $this->checkout();
        $this->fillCart(1);
        $this->toCheckout();
        $this->customer();
        $this->order();
        $this->pay('Paid');
        $this->client->getCookieJar()->clear();

        return $this->onlyOrder();
    }

    private function excluded(): Terms
    {
        $terms = new Terms($this->shirt->getId(), $this->shirt->getId());
        $terms->withdraw(WithdrawalRight::Excluded);

        return $terms;
    }

    /**
     * @return string what the visitor reads afterwards
     */
    private function withdraw(string $reference, string $email, string $products = ''): string
    {
        $this->client->request('GET', '/_hive/en/withdraw');
        self::assertResponseIsSuccessful();
        $this->send('purchase', '[next]', [
            'name' => 'Jan Bakker',
            'order_number' => $reference,
            'email' => $email,
            'products' => $products,
        ]);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('button[name$="[finish]"]', 'Confirm withdrawal');
        $this->send('confirm', '[finish]', []);
        self::assertResponseRedirects();

        return $this->client->followRedirect()->filter('.hive-form, [data-hive-form], main, body')->first()->text();
    }

    /**
     * @param array<string, string> $answers
     */
    private function send(string $step, string $button, array $answers): void
    {
        $this->step('withdrawal-' . $step, $button, $answers, 'withdrawal');
    }

    private function withdrawal(): void
    {
        $kind = self::getContainer()->get('test.withdrawal_form_kind');
        self::assertInstanceOf(WithdrawalFormKind::class, $kind);
        $starter = self::getContainer()->get('test.form_kind_starter');
        self::assertInstanceOf(FormKindStarter::class, $starter);
        $form = new Form('withdrawal', WithdrawalFormKind::KEY);
        $form->rename('Withdrawal');
        $form->changeSubmissionSettings(new SubmissionSettings('en'));
        foreach ($kind->requiredSteps() as $position => $required) {
            $form->formSteps()->add(new Step('withdrawal-' . $required->key, kindStep: $required->key)->retitle($required->title)->placeAt($position));
        }
        $starter->fill($form, $kind);
        $mail = $form->getMailSettings();
        $form->changeMailSettings($mail->withAdminMail($mail->adminMail()->withMode(AdminMailMode::None))->withFromEmail('shop@example.test'));
        $this->em->persist($form);
        $this->em->flush();
    }

    /**
     * @return array<string, mixed>
     */
    private function load(string $path): array
    {
        $this->client->request('GET', self::API . $path);
        self::assertResponseIsSuccessful();
        /** @var array<string, mixed> */
        return json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
    }
}
