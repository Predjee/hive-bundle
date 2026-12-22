<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Invoicing\Infrastructure\Check;

use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\Translation\IdentityTranslator;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Invoicing\Application\Layout\Block\PaymentQrCodeBlock;
use Yiggle\Hive\Invoicing\Application\Layout\Block\TaxNoteBlock;
use Yiggle\Hive\Invoicing\Application\Layout\InvoiceBlockRegistry;
use Yiggle\Hive\Invoicing\Application\Layout\QrCodeRendererInterface;
use Yiggle\Hive\Invoicing\Application\Layout\StandardInvoiceLayout;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceMode;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceBlockPlacement;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayout;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayoutDefinition;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceZone;
use Yiggle\Hive\Invoicing\Infrastructure\Check\InvoicePackagesCheck;
use Yiggle\Hive\Shared\Application\Check\CheckResult;
use Yiggle\Hive\Tests\Support\Invoicing\InMemoryFormInvoiceSettings;
use Yiggle\Hive\Tests\Support\Invoicing\InMemoryInvoiceLayouts;
use Yiggle\Hive\Tests\Support\Invoicing\InvoiceFixtures;

final class InvoicePackagesCheckTest extends TestCase
{
    private Form $form;

    public function testInvoicingAtPlacementWithoutTheSchedulerFails(): void
    {
        $result = $this->check(InvoiceMode::OnPlacement, scheduler: false)[0];

        self::assertSame('error', $result->status->value);
        self::assertStringContainsString('symfony/scheduler', $result->message);
    }

    public function testWithTheSchedulerItSaysWhatToConsume(): void
    {
        $result = $this->check(InvoiceMode::OnPlacement, scheduler: true)[0];

        self::assertSame('ok', $result->status->value);
        self::assertStringContainsString('scheduler_yiggle_hive', $result->message);
    }

    public function testFormsPaidBeforeTheirInvoiceNeedNoScheduler(): void
    {
        self::assertSame('skipped', $this->check(InvoiceMode::OnPayment, scheduler: false)[0]->status->value);
    }

    public function testAQrCodeOnTheLayoutWithoutItsPackageWarns(): void
    {
        $result = $this->check(InvoiceMode::OnPayment, scheduler: true, qrCodes: false, withQrCode: true)[1];

        self::assertSame('warning', $result->status->value);
        self::assertStringContainsString('hive.payment_qr_code', $result->message);
    }

    public function testALayoutWithoutTheQrCodeNeedsNoPackage(): void
    {
        self::assertSame('ok', $this->check(InvoiceMode::OnPayment, scheduler: true, qrCodes: false)[1]->status->value);
        self::assertSame('ok', $this->check(InvoiceMode::OnPayment, scheduler: true, qrCodes: true, withQrCode: true)[1]->status->value);
    }

    /**
     * @return list<CheckResult>
     */
    private function check(InvoiceMode $mode, bool $scheduler, bool $qrCodes = true, bool $withQrCode = false): array
    {
        // The settings hold their form weakly.
        $this->form = new Form('form');
        $layouts = new InMemoryInvoiceLayouts();
        if ($withQrCode) {
            $standard = StandardInvoiceLayout::definition()->toArray();
            $standard['zones'][InvoiceZone::Notes->value][] = new InvoiceBlockPlacement(PaymentQrCodeBlock::KEY)->toArray();
            $layout = new InvoiceLayout('Standard', new \DateTimeImmutable('2027-03-01'));
            $layout->saveVersion(InvoiceLayoutDefinition::fromArray($standard), null, StandardInvoiceLayout::brand(), InvoiceFixtures::anyBlock(), null, new \DateTimeImmutable('2027-03-01'));
            $layouts->layouts[] = $layout;
        }
        $renderer = $this->createStub(QrCodeRendererInterface::class);
        $renderer->method('isAvailable')->willReturn($qrCodes);
        $blocks = new InvoiceBlockRegistry(new ServiceLocator([
            PaymentQrCodeBlock::KEY => static fn (): PaymentQrCodeBlock => new PaymentQrCodeBlock($renderer),
            TaxNoteBlock::KEY => static fn (): TaxNoteBlock => new TaxNoteBlock(),
        ]));

        return new InvoicePackagesCheck(
            InMemoryFormInvoiceSettings::with($this->form, $mode),
            $layouts,
            $blocks,
            new IdentityTranslator(),
            static fn (): bool => $scheduler,
        )->check();
    }
}
