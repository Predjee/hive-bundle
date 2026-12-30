<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Payment\Application;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\Translation\LocaleSwitcher;
use Yiggle\Hive\Form\Application\Condition\ConditionEvaluator;
use Yiggle\Hive\Form\Application\Locale\FormLocale;
use Yiggle\Hive\Form\Application\OptionSource\OptionSourceRegistry;
use Yiggle\Hive\Form\Application\Pricing\PriceCalculatorInterface;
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
use Yiggle\Hive\Pricing\Application\FieldType\FieldPriceRegistry;
use Yiggle\Hive\Submission\Application\Flow\SubmittedDataRejected;
use Yiggle\Hive\Tax\Application\CustomerTaxProfileReader;
use Yiggle\Hive\Tax\Application\FormSales;
use Yiggle\Hive\Tax\Application\Regime\EuVat\EuVatRegime;
use Yiggle\Hive\Tax\Application\Regime\TaxQuoter;
use Yiggle\Hive\Tax\Application\Regime\TaxRegimeRegistry;
use Yiggle\Hive\Tax\Domain\Model\SalesRegion;
use Yiggle\Hive\Tests\Support\Ordering\InMemoryShopSettings;
use Yiggle\Hive\Tests\Support\Payment\InMemoryFormPaymentSettings;
use Yiggle\Hive\Tests\Support\Payment\PaymentProfiles;
use Yiggle\Hive\Tests\Support\Pricing\PriceCalculators;
use Yiggle\Hive\Tests\Support\Shared\OneLanguage;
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
        self::assertSame(OrderPaymentMethod::Online, $this->choice()->chosen($this->form, $data));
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

    public function testAnOrderOverTheLimitIsRefusedWithTheLimit(): void
    {
        $offer = new PaymentSettings(PaymentMode::Online, 'fake', fixedAmount: '100.00')->withTransfer(new TransferOffer(true, true, 10_000));
        $this->settings->save($this->form, $offer);
        self::assertSame('offline', $this->processor()->process($this->form, $this->answers(null, null, 'offline'))['step'][self::TRANSFER], 'The limit itself is allowed.');

        $this->settings->save($this->form, $offer->withFixedAmount('100.01'));
        try {
            $this->processor()->process($this->form, $this->answers(null, null, 'offline'));
            self::fail('The order is too large to pay afterwards.');
        } catch (SubmittedDataRejected $exception) {
            self::assertSame([PaymentMethodProcessor::OVER_LIMIT, [
                '%limit%' => '€100.00',
            ]], [$exception->translationKey, $exception->parameters]);
        }
        self::assertArrayNotHasKey(self::TRANSFER, $this->processor()->process($this->form, $this->answers(null, null, 'online'))['step']);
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
        return new PaymentMethodChoice($this->settings, PaymentProfiles::charges($this->settings, self::createConfiguredStub(PriceCalculatorInterface::class, [
            'pricesFieldType' => true,
            'canCost' => true,
        ])));
    }

    private function processor(): PaymentMethodProcessor
    {
        return new PaymentMethodProcessor(
            $this->choice(),
            new FormSales($this->settings, new InMemoryShopSettings(), new OptionSourceRegistry(), new OrderLineSourceRegistry()),
            PriceCalculators::build(new FieldPriceRegistry(new ServiceLocator([])), new ConditionEvaluator(), paymentSettings: $this->settings),
            new FormLocale(new LocaleSwitcher('en', []), new OneLanguage()),
            new CustomerTaxProfileReader(new TaxQuoter(new TaxRegimeRegistry([new EuVatRegime()]), new FixedSellerTaxProfile('NL'))),
        );
    }
}
