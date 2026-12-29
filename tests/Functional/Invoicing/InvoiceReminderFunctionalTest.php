<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Invoicing;

use Symfony\Component\Mime\Email;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Form\Domain\Mail\AdminMailMode;
use Yiggle\Hive\Form\Domain\Mail\StatusMail;
use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Form\Domain\Model\StepField;
use Yiggle\Hive\Invoicing\Application\Overdue\InvoiceReminders;
use Yiggle\Hive\Invoicing\Domain\Mail\InvoiceMailType;
use Yiggle\Hive\Invoicing\Domain\Model\FormInvoiceSettings;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceMode;
use Yiggle\Hive\Ordering\Domain\Event\OrderPlacedEvent;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Model\OrderBuyer;
use Yiggle\Hive\Ordering\Domain\Model\OrderLine;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineAmounts;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineKind;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineText;
use Yiggle\Hive\Ordering\Domain\Model\OrderPaymentMethod;
use Yiggle\Hive\Payment\Domain\Model\FormPaymentSettings;
use Yiggle\Hive\Payment\Domain\Model\PaymentMode;
use Yiggle\Hive\Payment\Domain\Model\PaymentSettings;
use Yiggle\Hive\Submission\Domain\Model\AnswerKeys;
use Yiggle\Hive\Submission\Domain\Model\SearchText;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Tests\Functional\FunctionalTestCase;
use Yiggle\Hive\Tests\Support\Invoicing\InvoiceFixtures;

final class InvoiceReminderFunctionalTest extends FunctionalTestCase
{
    private const string SUBJECT = 'Please pay our invoice';

    protected function setUp(): void
    {
        parent::setUp();
        $this->client->disableReboot();
    }

    public function testAReminderGoesOutOnceAfterTheDueDate(): void
    {
        $this->invoicedOrder();
        self::assertSame(0, $this->reminders()->send(), 'Not before the due date.');

        $this->dueDaysAgo(1);
        $before = \count(self::getMailerMessages());

        self::assertSame(1, $this->reminders()->send());
        $this->em->clear();
        self::assertSame(0, $this->reminders()->send(), 'A second run reminds no second time.');

        $mails = \array_slice(self::getMailerMessages(), $before);
        self::assertCount(1, $mails);
        self::assertInstanceOf(Email::class, $mails[0]);
        self::assertSame(self::SUBJECT, $mails[0]->getSubject());
        self::assertSame('ann@example.test', $mails[0]->getTo()[0]->getAddress());
        self::assertSame(1, (int) $this->em->getConnection()->fetchOne('SELECT reminders_sent FROM hive_invoices'));
    }

    public function testAReminderSaysWhatIsStillOpenAndHowToPayIt(): void
    {
        $order = $this->invoicedOrder();
        $order->offlinePayments()->receive(500, new \DateTimeImmutable(), new \DateTimeImmutable());
        $this->em->flush();
        $this->dueDaysAgo(1);
        $before = \count(self::getMailerMessages());

        self::assertSame(1, $this->reminders()->send());

        $mail = \array_slice(self::getMailerMessages(), $before)[0];
        self::assertInstanceOf(Email::class, $mail);
        $reference = (string) $this->em->getConnection()->fetchOne('SELECT payment_reference FROM hive_invoices');
        foreach ([
            'html' => html_entity_decode(strip_tags((string) $mail->getHtmlBody())),
            'text' => (string) $mail->getTextBody(),
        ] as $part => $body) {
            $body = str_replace("\u{a0}", ' ', $body);
            self::assertMatchesRegularExpression('/Amount due:?\s*€\s?10\.00/', $body, $part . ': what is still open, not the € 15.00 invoiced.');
            self::assertStringContainsString($reference, $body, $part);
            self::assertStringContainsString('NL91 ABNA 0417 1643 00', $body, $part);
            self::assertStringContainsString('/_hive/en/invoice/', (string) ($part === 'html' ? $mail->getHtmlBody() : $body), $part . ': the link to the invoice.');
            self::assertStringContainsString('has passed. Please pay as soon as possible', $body, $part . ': it does not ask to pay before a day that is gone.');
            self::assertStringNotContainsString('Please pay within', $body, $part);
        }
    }

    public function testAPaidOrderIsNotReminded(): void
    {
        $order = $this->invoicedOrder();
        $order->offlinePayments()->receive($order->getTotal()->minor, new \DateTimeImmutable(), new \DateTimeImmutable());
        $this->em->flush();
        $this->dueDaysAgo(1);
        $before = \count(self::getMailerMessages());

        self::assertSame(0, $this->reminders()->send());
        self::assertCount($before, self::getMailerMessages());
    }

    private function invoicedOrder(): Order
    {
        $form = new Form('reminder-walk');
        $form->rename('Walk');
        $step = new Step('contact');
        $form->formSteps()->add($step);
        $field = new Field('email-field');
        $field->rename('email');
        $field->relabel('E-mail');
        $field->changeType('email');
        $step->addStepField(new StepField($step, $field));
        $form->changeMailSettings($form->getMailSettings()
            ->withFromEmail('shop@example.test')
            ->withAdminMail($form->getMailSettings()->adminMail()->withMode(AdminMailMode::None))
            ->withCustomerMail($form->getMailSettings()->customerMail()
                ->withToField('email')
                ->withDisabled(true))
            ->withStatusMail(InvoiceMailType::InvoiceReminder, new StatusMail(true, self::SUBJECT)));
        $submission = new Submission($form, 'reminder-submission');
        $submission->recordAnswers([
            'contact' => [
                'email' => 'ann@example.test',
            ],
        ], SearchText::none(), AnswerKeys::none());
        $submission->returnTo('https://shop.example.test/walk');
        $submission->complete();
        $order = new Order($submission, 'EUR', [
            new OrderLine(0, OrderLineKind::Item, new OrderLineText('Walk'), new OrderLineAmounts(1, 1500, true, 1500, 0, 1500)),
        ], new \DateTimeImmutable('-2 days'), new OrderBuyer(paymentMethod: OrderPaymentMethod::Offline));
        $this->em->persist($form);
        $this->em->persist($submission);
        $this->em->persist(new FormPaymentSettings($form, new PaymentSettings(PaymentMode::Offline)));
        $this->em->persist(new FormInvoiceSettings($form, InvoiceMode::OnPlacement, 14, [1]));
        $this->em->persist($order);
        $this->em->persist(InvoiceFixtures::completeShop());
        $this->em->flush();

        $events = self::getContainer()->get('event_dispatcher');
        self::assertInstanceOf(EventDispatcherInterface::class, $events);
        $events->dispatch(new OrderPlacedEvent($order));

        return $order;
    }

    private function dueDaysAgo(int $days): void
    {
        $this->em->getConnection()->executeStatement('UPDATE hive_invoices SET due_date = ?', [new \DateTimeImmutable(\sprintf('-%d days', $days))->format('Y-m-d')]);
        $this->em->clear();
    }

    private function reminders(): InvoiceReminders
    {
        $reminders = self::getContainer()->get(InvoiceReminders::class);
        self::assertInstanceOf(InvoiceReminders::class, $reminders);

        return $reminders;
    }
}
