<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Payment\Application;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Form\Application\OptionSource\OptionSourceRegistry;
use Yiggle\Hive\Form\Domain\FieldType\FieldRole;
use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Form\Domain\Model\StepField;
use Yiggle\Hive\Ordering\Application\OrderLine\OrderLineSourceRegistry;
use Yiggle\Hive\Ordering\Domain\Model\Buyers;
use Yiggle\Hive\Ordering\Domain\Model\OrderPaymentMethod;
use Yiggle\Hive\Payment\Application\PaymentMethodChoice;
use Yiggle\Hive\Payment\Application\PaymentMethodProcessor;
use Yiggle\Hive\Payment\Domain\Model\PaymentMode;
use Yiggle\Hive\Payment\Domain\Model\PaymentSettings;
use Yiggle\Hive\Payment\Domain\Model\TransferOffer;
use Yiggle\Hive\Submission\Application\Flow\SubmittedDataRejected;
use Yiggle\Hive\Tax\Application\CustomerTaxProfileReader;
use Yiggle\Hive\Tax\Application\FormSales;
use Yiggle\Hive\Tax\Application\Regime\EuVat\EuVatRegime;
use Yiggle\Hive\Tax\Application\Regime\TaxQuoter;
use Yiggle\Hive\Tax\Application\Regime\TaxRegimeRegistry;
use Yiggle\Hive\Tax\Domain\Model\SalesRegion;
use Yiggle\Hive\Tests\Support\Ordering\InMemoryShopSettings;
use Yiggle\Hive\Tests\Support\Payment\InMemoryFormPaymentSettings;
use Yiggle\Hive\Tests\Support\Tax\FixedSellerTaxProfile;

#[CoversClass(PaymentMethodProcessor::class)]
#[CoversClass(PaymentMethodChoice::class)]
final class PaymentMethodProcessorTest extends TestCase
{
    private const string TRANSFER = PaymentMethodChoice::FIELD;

    private Form $form;

    private InMemoryFormPaymentSettings $settings;

    #[\Override]
    protected function setUp(): void
    {
        $this->form = new Form('form');
        $step = new Step('step');
        $this->form->formSteps()->add($step);
        foreach ([
            'company' => FieldRole::CompanyName,
            'tax' => FieldRole::TaxId,
        ] as $name => $role) {
            $field = new Field($name);
            $field->rename($name);
            $field->changeType('text');
            $field->configure([
                'role' => $role->value,
            ]);
            $step->addStepField(new StepField($step, $field));
        }
        $this->settings = InMemoryFormPaymentSettings::with($this->form, $this->online(true));
    }

    public function testABusinessWithCompanyAndTaxIdMayPayByTransfer(): void
    {
        $data = $this->processor()->process($this->form, $this->answers('Acme BV', 'BE0123456789', 'offline'));

        self::assertSame('offline', $data['step'][self::TRANSFER]);
        self::assertSame(OrderPaymentMethod::Offline, $this->choice()->chosen($this->form, $data));
    }

    public function testABuyerWithoutATaxIdIsRefusedTransfer(): void
    {
        $this->expectException(SubmittedDataRejected::class);
        $this->expectExceptionMessage(PaymentMethodProcessor::BUSINESSES_ONLY);

        $this->processor()->process($this->form, $this->answers('Acme BV', '', 'offline'));
    }

    public function testEveryoneMayPayByTransferWhereTheFormSaysSo(): void
    {
        $this->settings->save($this->form, $this->online(true)->withTransfer(new TransferOffer(true, true)));

        $data = $this->processor()->process($this->form, $this->answers(null, null, 'offline'));

        self::assertSame(OrderPaymentMethod::Offline, $this->choice()->chosen($this->form, $data));
    }

    public function testAFormThatDoesNotOfferTransferIgnoresTheAnswer(): void
    {
        $this->settings->save($this->form, $this->online(false));

        $data = $this->processor()->process($this->form, $this->answers(null, null, 'offline'));

        self::assertArrayNotHasKey(self::TRANSFER, $data['step']);
        self::assertSame(OrderPaymentMethod::Online, $this->choice()->chosen($this->form, $this->answers(null, null, 'offline')));
    }

    public function testChoosingOnlineKeepsNothing(): void
    {
        $data = $this->processor()->process($this->form, $this->answers(null, null, 'online'));

        self::assertArrayNotHasKey(self::TRANSFER, $data['step']);
        self::assertSame(OrderPaymentMethod::Online, $this->choice()->chosen($this->form, $data));
    }

    public function testAnOfflineFormIsAlwaysPaidOffline(): void
    {
        $this->settings->save($this->form, new PaymentSettings(PaymentMode::Offline));

        self::assertSame(OrderPaymentMethod::Offline, $this->choice()->chosen($this->form, []));
    }

    private function online(bool $transfer): PaymentSettings
    {
        return new PaymentSettings(PaymentMode::Online, 'fake')
            ->withOwnCustomers(Buyers::Businesses, SalesRegion::Abroad)
            ->withBusinessTransferAllowed($transfer);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function answers(?string $company, ?string $taxId, string $method): array
    {
        return [
            'step' => array_filter([
                'company' => $company,
                'tax' => $taxId,
                self::TRANSFER => $method,
            ], static fn (?string $value): bool => $value !== null),
        ];
    }

    private function choice(): PaymentMethodChoice
    {
        return new PaymentMethodChoice($this->settings);
    }

    private function processor(): PaymentMethodProcessor
    {
        return new PaymentMethodProcessor(
            $this->choice(),
            new FormSales($this->settings, new InMemoryShopSettings(), new OptionSourceRegistry(), new OrderLineSourceRegistry()),
            new CustomerTaxProfileReader(new TaxQuoter(new TaxRegimeRegistry([new EuVatRegime()]), new FixedSellerTaxProfile('NL'))),
        );
    }
}
