<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Invoicing\Infrastructure\Sulu\Inbox;

use PHPUnit\Framework\TestCase;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Translation\IdentityTranslator;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Invoicing\Domain\Model\Invoice;
use Yiggle\Hive\Invoicing\Infrastructure\Sulu\Inbox\InvoiceDocumentsDetailContributor;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Repository\OrderRepositoryInterface;
use Yiggle\Hive\Shared\Application\Money\MoneyFormatter;
use Yiggle\Hive\Submission\Application\Admin\SubmissionDetailSection;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Tests\Support\Invoicing\InMemoryInvoices;
use Yiggle\Hive\Tests\Support\Invoicing\InvoiceFixtures;

final class InvoiceDocumentsDetailContributorTest extends TestCase
{
    public function testTheOrdersInvoicesAreDocumentsWithADownloadPath(): void
    {
        $submission = new Submission(new Form('form'), 'submission');
        $order = InvoiceFixtures::order($submission);
        $invoices = new InMemoryInvoices();
        $invoices->issued[] = Invoice::forOrder($order, InvoiceFixtures::completeShop(), InvoiceFixtures::layoutVersion(), '2027-00001', new \DateTimeImmutable('2027-03-01'));

        $sections = array_map(static fn (SubmissionDetailSection $section): array => $section->toArray(), $this->contributor($order, $invoices)->sections($submission, 'en'));

        self::assertSame([[
            'label' => 'yiggle_hive.submission.inbox.detail.document.invoice',
            'href' => '/admin/api/hive/invoices/' . $invoices->issued[0]->getId(),
        ]], array_column($sections, null, 'type')['documents']['items']);
    }

    public function testNoSectionWithoutDocuments(): void
    {
        $submission = new Submission(new Form('form'), 'submission');

        self::assertSame([], $this->contributor(InvoiceFixtures::order($submission), new InMemoryInvoices())->sections($submission, 'en'));
        self::assertSame([], $this->contributor(null, new InMemoryInvoices())->sections($submission, 'en'));
    }

    public function testWithoutTheInvoicesPermissionNoDocumentIsListed(): void
    {
        $submission = new Submission(new Form('form'), 'submission');
        $order = InvoiceFixtures::order($submission);
        $invoices = new InMemoryInvoices();
        $invoices->issued[] = Invoice::forOrder($order, InvoiceFixtures::completeShop(), InvoiceFixtures::layoutVersion(), '2027-00001', new \DateTimeImmutable('2027-03-01'));

        self::assertSame([], $this->contributor($order, $invoices, mayViewInvoices: false)->sections($submission, 'en'));
    }

    private function contributor(?OrderInterface $order, InMemoryInvoices $invoices, bool $mayViewInvoices = true): InvoiceDocumentsDetailContributor
    {
        $orders = $this->createStub(OrderRepositoryInterface::class);
        $orders->method('findBySubmission')->willReturn($order);
        $urls = $this->createStub(UrlGeneratorInterface::class);
        $urls->method('generate')->willReturnCallback(static fn (string $route, array $parameters): string => '/admin/api/hive/invoices/' . $parameters['id']);

        $security = $this->createStub(SecurityCheckerInterface::class);
        $security->method('hasPermission')->willReturn($mayViewInvoices);

        return new InvoiceDocumentsDetailContributor($orders, $invoices, new MoneyFormatter(), new IdentityTranslator(), $urls, $security);
    }
}
