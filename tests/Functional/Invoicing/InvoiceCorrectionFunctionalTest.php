<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Invoicing;

use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Invoicing\Application\Invoice\InvoiceIssuer;
use Yiggle\Hive\Invoicing\Domain\Model\FormInvoiceSettings;
use Yiggle\Hive\Invoicing\Domain\Model\Invoice;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceAddressee;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceMode;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceType;
use Yiggle\Hive\Invoicing\Domain\Model\PaymentRequest;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Model\OrderState;
use Yiggle\Hive\Payment\Domain\Model\PaymentStatus;
use Yiggle\Hive\Payment\Domain\Model\SubmissionPayment;
use Yiggle\Hive\Submission\Application\Retention\RemovalGuards;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Submission\Domain\Model\SubmissionMustStay;
use Yiggle\Hive\Tests\Functional\FunctionalTestCase;
use Yiggle\Hive\Tests\Support\Invoicing\InvoiceFixtures;

/**
 * "Can our company name be on the invoice?", a week after it was paid.
 */
final class InvoiceCorrectionFunctionalTest extends FunctionalTestCase
{
    private const string URL = '/admin/api/hive/submissions/submission/invoice-correction';

    public function testAnInvoiceWithTheWrongNameIsCreditedAndReplaced(): void
    {
        $this->invoiced();
        self::assertStringContainsString('Correct the invoice', $this->pane());
        $this->client->request('GET', self::URL);
        self::assertResponseIsSuccessful();
        $old = $this->answer()['number'];

        $this->client->jsonRequest('POST', self::URL, [
            'companyName' => ' ',
        ]);
        self::assertResponseStatusCodeSame(422);
        self::assertSame('Fill in a company or a name.', $this->answer()['message']);
        self::assertCount(1, $this->documents());

        $this->correct('Bakker B.V.');
        [$wrong, $credit, $right] = $this->documents();
        self::assertSame([$old, InvoiceType::CreditNote, $old], [$wrong->getNumber(), $credit->getType(), $credit->getCreditedInvoiceNumber()]);
        self::assertSame([InvoiceType::Invoice, 'Bakker B.V.', 'PO-17'], [$right->getType(), $right->getCustomer()['companyName'], $right->getCustomer()['reference'] ?? null]);
        self::assertNotSame('Bakker B.V.', $wrong->getCustomer()['companyName'], 'What was issued stays as it was.');
        self::assertSame([0, $wrong->getTotalMinor()], [$wrong->getTotalMinor() + $credit->getTotalMinor(), $right->getTotalMinor()]);
        self::assertSame($wrong->getLines(), $right->getLines());
        self::assertSame(OrderState::Paid, $right->getOrder()?->getState());

        $this->correct('Bakker Holding B.V.');
        $documents = $this->documents();
        self::assertCount(5, $documents);
        self::assertSame($right->getNumber(), $documents[3]->getCreditedInvoiceNumber());

        $issuer = self::getContainer()->get(InvoiceIssuer::class);
        self::assertInstanceOf(InvoiceIssuer::class, $issuer);
        $order = $documents[4]->getOrder();
        self::assertInstanceOf(Order::class, $order);
        self::assertSame($documents[4]->getNumber(), $issuer->creditNote($order, 'refund-1')?->getCreditedInvoiceNumber(), 'A refund credits the one that counts.');
        self::assertStringNotContainsString('Correct the invoice', $this->pane());
        $this->client->jsonRequest('POST', self::URL, [
            'name' => 'Too late',
        ]);
        self::assertResponseStatusCodeSame(422);
    }

    public function testAnOrderWithAnInvoiceIsNotDeleted(): void
    {
        $this->invoiced();
        $this->client->jsonRequest('DELETE', '/admin/api/hive/submissions/submission');
        self::assertResponseStatusCodeSame(422);
        self::assertStringStartsWith('It has an invoice', $this->answer()['message']);

        $this->client->jsonRequest('POST', '/admin/api/hive/submission-batches/removed', [
            'ids' => ['submission'],
        ]);
        self::assertResponseIsSuccessful();
        self::assertSame('Deleted: 0. Kept for your books, as they have an invoice: 1.', $this->answer()['message']);
        self::assertCount(1, $this->documents());
        self::assertNotNull($this->documents()[0]->getOrder());

        $guards = self::getContainer()->get(RemovalGuards::class);
        self::assertInstanceOf(RemovalGuards::class, $guards);
        $guards->assertFormMayGo('another');
        $this->expectException(SubmissionMustStay::class);
        $guards->assertFormMayGo('form');
    }

    public function testOnlyTheNewInvoiceStillAsksForTheMoney(): void
    {
        $order = InvoiceFixtures::order(new Submission(new Form('form'), 'submission'));
        $placed = new \DateTimeImmutable('2027-03-01');
        $shop = InvoiceFixtures::completeShop();
        $wrong = Invoice::forOrder($order, $shop, InvoiceFixtures::layoutVersion(), '2027-00001', $placed, new PaymentRequest($placed, 14, 'REF-1'));
        $later = new \DateTimeImmutable('2027-04-01');
        self::assertTrue($wrong->isOverdueOn($later));

        $wrong->makeWay();
        $right = $wrong->correctedTo(InvoiceAddressee::entered([
            'companyName' => 'Bakker B.V.',
        ]), $shop, InvoiceFixtures::layoutVersion(), '2027-00003', $later);
        self::assertSame([false, true], [$wrong->isOverdueOn($later), $right->isOverdueOn($later)]);
        self::assertSame([$wrong->getAmountDueMinor(), '2027-03-15', 'REF-1'], [$right->getAmountDueMinor(), $right->getDueDate()?->format('Y-m-d'), $right->getPaymentReference()], 'No new term, and the reference the customer may have written down.');
    }

    private function correct(string $company): void
    {
        $this->client->jsonRequest('POST', self::URL, [
            'companyName' => $company,
            'name' => 'Jan Bakker',
            'reference' => 'PO-17',
        ]);
        self::assertResponseIsSuccessful((string) $this->client->getResponse()->getContent());
    }

    private function invoiced(): void
    {
        $this->client->disableReboot();
        $form = new Form('form');
        $form->rename('Order');
        $submission = new Submission($form, 'submission');
        $order = InvoiceFixtures::order($submission);
        $payment = new SubmissionPayment($submission, $order->getTotal()->minor, 'EUR', 'test')->recordCheckout('tr_1');
        $payment->transitionTo(PaymentStatus::Completed);
        $order->followPayment($payment, true, new \DateTimeImmutable());
        array_map($this->em->persist(...), [$form, $submission, $payment, new FormInvoiceSettings($form, InvoiceMode::OnPayment), $order, InvoiceFixtures::completeShop()]);
        $this->em->flush();
        $issuer = self::getContainer()->get(InvoiceIssuer::class);
        self::assertInstanceOf(InvoiceIssuer::class, $issuer);
        self::assertNotNull($issuer->invoice($order));
    }

    /**
     * @return list<Invoice>
     */
    private function documents(): array
    {
        $this->em->clear();

        return $this->em->getRepository(Invoice::class)->findBy([], [
            'number' => 'ASC',
        ]);
    }

    private function pane(): string
    {
        $this->client->request('GET', '/admin/api/hive/submissions/submission');
        self::assertResponseIsSuccessful();

        return (string) $this->client->getResponse()->getContent();
    }

    /**
     * @return array{number: string, message: string}
     */
    private function answer(): array
    {
        /** @var array{number: string, message: string} $answer */
        $answer = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);

        return $answer;
    }
}
