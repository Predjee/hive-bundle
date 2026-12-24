<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Invoicing;

use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Mailer\Event\MessageEvent;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Mime\Email;
use Yiggle\Hive\Form\Domain\Mail\AdminMailMode;
use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Form\Domain\Model\StepField;
use Yiggle\Hive\Invoicing\Application\EInvoice\Delivery\Message\SendEInvoice;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceDeliveryFailed;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceDeliveryStatus;
use Yiggle\Hive\Invoicing\Domain\Event\InvoiceIssuedEvent;
use Yiggle\Hive\Invoicing\Domain\Model\EInvoiceDelivery;
use Yiggle\Hive\Invoicing\Domain\Model\Invoice;
use Yiggle\Hive\Notification\Application\Mail\Port\CustomerMailerInterface;
use Yiggle\Hive\Ordering\Domain\Model\BillingDetails;
use Yiggle\Hive\Shared\Domain\Tax\TaxScheme;
use Yiggle\Hive\Submission\Domain\Model\AnswerKeys;
use Yiggle\Hive\Submission\Domain\Model\SearchText;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Tax\Domain\Model\CustomerTaxProfile;
use Yiggle\Hive\Tax\Domain\Model\TaxIdCheck;
use Yiggle\Hive\Tests\Functional\FunctionalTestCase;
use Yiggle\Hive\Tests\Support\Invoicing\FakePeppolAccessPoint;
use Yiggle\Hive\Tests\Support\Invoicing\InvoiceFixtures;

/**
 * The mail that links an invoice goes out right after it is issued, while the send over Peppol waits in the queue.
 */
final class EInvoiceMailFunctionalTest extends FunctionalTestCase
{
    private const string BUYER = '0208:0455566636';

    private const string FOLLOW_UP = 'Your e-invoice';

    public function testABuyerOnPeppolGetsItThereAndNotAlsoByMail(): void
    {
        $this->accessPoint()->registered = [self::BUYER];
        $invoice = $this->issue();
        $this->mailCustomer();

        self::assertSame(EInvoiceDeliveryStatus::Sent, $this->delivery($invoice)->status());
        self::assertEmailCount(1);
        self::assertSame([], $this->ublFiles(0));
    }

    public function testABuyerNotOnPeppolGetsItWithTheMail(): void
    {
        $invoice = $this->issue();
        $this->mailCustomer();

        self::assertSame(EInvoiceDeliveryStatus::NotReached, $this->delivery($invoice)->status());
        self::assertEmailCount(1);
        self::assertSame(['invoice-2027-00001.xml'], $this->ublFiles(0));
    }

    public function testAFailedLookupLeavesItOutOfTheMailAndAMailWithItFollowsOnceNoNetworkTakesIt(): void
    {
        $this->accessPoint()->lookupFailure = EInvoiceDeliveryFailed::temporarily('SMP not reachable');
        $invoice = $this->issue();
        $this->mailCustomer();
        self::assertSame([], $this->ublFiles(0));

        $this->accessPoint()->lookupFailure = null;
        $this->send($invoice);
        $this->send($invoice);

        self::assertSame(EInvoiceDeliveryStatus::NotReached, $this->delivery($invoice)->status());
        self::assertEmailCount(2);
        self::assertSame(self::FOLLOW_UP, $this->mail(1)->getSubject());
        self::assertSame(['invoice-2027-00001.xml'], $this->ublFiles(1));
    }

    public function testARefusalReportedTwiceSendsOneMailWithIt(): void
    {
        $this->accessPoint()->registered = [self::BUYER];
        $invoice = $this->issue();
        $this->mailCustomer();
        self::assertSame([], $this->ublFiles(0));
        $refusal = (string) json_encode([
            'id' => $this->delivery($invoice)->messageId(),
            'status' => 'failed',
        ]);
        $sent = $this->recordSentMails();

        foreach ([1, 2] as $report) {
            $this->client->request('POST', '/_hive/e-invoice/webhook', server: [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_TEST_SIGNATURE' => 'valid',
            ], content: $refusal);
        }

        self::assertSame(EInvoiceDeliveryStatus::Failed, $this->delivery($invoice)->status());
        $mails = $sent->getArrayCopy();
        self::assertCount(1, $mails);
        self::assertSame(self::FOLLOW_UP, $mails[0]->getSubject());
        self::assertSame(['invoice-2027-00001.xml'], $this->xmlAttachments($mails[0]));
    }

    /**
     * Symfony 7.4 empties the mailer's message log before every request after the first, so mails sent across
     * requests are recorded here.
     *
     * @return \ArrayObject<int, Email>
     */
    private function recordSentMails(): \ArrayObject
    {
        /** @var \ArrayObject<int, Email> $sent */
        $sent = new \ArrayObject();
        $this->service(EventDispatcherInterface::class)->addListener(
            MessageEvent::class,
            static function (MessageEvent $event) use ($sent): void {
                $message = $event->getMessage();
                if (! $event->isQueued() && $message instanceof Email) {
                    $sent[] = $message;
                }
            },
        );

        return $sent;
    }

    private function issue(): Invoice
    {
        $this->client->disableReboot();
        $form = $this->form();
        $submission = new Submission($form, 'e-invoice-submission');
        $submission->recordAnswers([
            'contact' => [
                'email' => 'buyer@example.test',
            ],
        ], SearchText::none(), AnswerKeys::none());
        $customer = new CustomerTaxProfile('BE', true, 'Klant NV', 'BE0455566636', TaxIdCheck::Verified);
        $order = InvoiceFixtures::order($submission, $customer, TaxScheme::ReverseCharge, new BillingDetails(null, 'Meir 10', '2000', 'Antwerpen', 'PO-4711'));
        $shop = InvoiceFixtures::completeShop();
        $shop->changeBusiness($shop->business()->withChamberOfCommerceNumber('40123456'));
        $layoutVersion = InvoiceFixtures::layoutVersion();
        $invoice = Invoice::forOrder($order, $shop, $layoutVersion, '2027-00001', new \DateTimeImmutable('2027-03-01'));
        foreach ([$form, $submission, $order, $shop, $layoutVersion->getLayout(), $invoice] as $entity) {
            $this->em->persist($entity);
        }
        $this->em->flush();
        $this->service(EventDispatcherInterface::class)->dispatch(new InvoiceIssuedEvent($invoice));

        return $invoice;
    }

    private function form(): Form
    {
        $form = new Form('e-invoice-form');
        $step = new Step('contact');
        $form->formSteps()->add($step);
        $field = new Field('email-field');
        $field->rename('email');
        $field->changeType('email');
        $step->addStepField(new StepField($step, $field));
        $form->changeMailSettings($form->getMailSettings()
            ->withFromEmail('shop@example.test')
            ->withAdminMail($form->getMailSettings()->adminMail()->withMode(AdminMailMode::None))
            ->withCustomerMail($form->getMailSettings()->customerMail()->withToField('email')->withDisabled(false)));

        return $form;
    }

    private function mailCustomer(): void
    {
        $submission = $this->em->find(Submission::class, 'e-invoice-submission') ?? self::fail('No submission.');
        self::assertTrue($this->service(CustomerMailerInterface::class)->sendCustomerMail($submission));
    }

    private function send(Invoice $invoice): void
    {
        $this->service(MessageBusInterface::class)->dispatch(new SendEInvoice($invoice->getId()));
    }

    private function delivery(Invoice $invoice): EInvoiceDelivery
    {
        $this->em->clear();

        return $this->em->getRepository(EInvoiceDelivery::class)->findOneBy([
            'invoiceId' => $invoice->getId(),
        ]) ?? self::fail('No delivery.');
    }

    private function mail(int $index): Email
    {
        $mail = self::getMailerMessage($index);
        self::assertInstanceOf(Email::class, $mail);

        return $mail;
    }

    /**
     * @return list<string>
     */
    private function ublFiles(int $index): array
    {
        return $this->xmlAttachments($this->mail($index));
    }

    /**
     * @return list<string>
     */
    private function xmlAttachments(Email $mail): array
    {
        $files = [];
        foreach ($mail->getAttachments() as $attachment) {
            if ($attachment->getMediaSubtype() === 'xml') {
                $files[] = (string) $attachment->getFilename();
            }
        }

        return $files;
    }

    private function accessPoint(): FakePeppolAccessPoint
    {
        return $this->service(FakePeppolAccessPoint::class);
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $id
     *
     * @return T
     */
    private function service(string $id): object
    {
        $service = self::getContainer()->get($id);
        self::assertInstanceOf($id, $service);

        return $service;
    }
}
