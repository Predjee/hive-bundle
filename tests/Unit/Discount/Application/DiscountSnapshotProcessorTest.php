<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Discount\Application;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\Translation\LocaleSwitcher;
use Yiggle\Hive\Discount\Application\DiscountCodeHolds;
use Yiggle\Hive\Discount\Application\DiscountResolver;
use Yiggle\Hive\Discount\Application\DiscountSnapshotProcessor;
use Yiggle\Hive\Discount\Domain\Model\DiscountCode;
use Yiggle\Hive\Discount\Domain\Model\DiscountConditions;
use Yiggle\Hive\Form\Application\Condition\ConditionEvaluator;
use Yiggle\Hive\Form\Application\Locale\FormLocale;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Payment\Domain\Model\PaymentSettings;
use Yiggle\Hive\Pricing\Application\FieldType\FieldPriceRegistry;
use Yiggle\Hive\Submission\Application\Flow\SubmittedDataRejected;
use Yiggle\Hive\Tests\Support\Discount\FixedDiscountHolder;
use Yiggle\Hive\Tests\Support\Discount\InMemoryDiscountCodes;
use Yiggle\Hive\Tests\Support\Payment\InMemoryFormPaymentSettings;
use Yiggle\Hive\Tests\Support\Pricing\PriceCalculators;
use Yiggle\Hive\Tests\Support\Shared\OneLanguage;

final class DiscountSnapshotProcessorTest extends TestCase
{
    private InMemoryDiscountCodes $codes;

    private FixedDiscountHolder $holder;

    private InMemoryFormPaymentSettings $paymentSettings;

    private Form $form;

    private DiscountSnapshotProcessor $processor;

    #[\Override]
    protected function setUp(): void
    {
        $clock = new MockClock('2026-06-01 12:00:00');
        $this->codes = new InMemoryDiscountCodes(
            new DiscountCode()->changeCode('ONCE')->changeValue(10)->limitUses(1),
            new DiscountCode()->changeCode('SPRING')->changeValue(10),
            new DiscountCode()->changeCode('FROM50')->changeValue(10)->changeConditions(new DiscountConditions(5000, false)),
        );
        $this->holder = new FixedDiscountHolder();
        $this->paymentSettings = new InMemoryFormPaymentSettings();
        $this->form = new Form('form');
        $this->form->formSteps()->add(new Step('step'));
        $this->paymentSettings->save($this->form, new PaymentSettings()->withDiscountCodesEnabled(true));
        $resolver = new DiscountResolver($this->codes, $clock, $this->paymentSettings, $this->holder);
        $this->processor = new DiscountSnapshotProcessor(
            $resolver,
            new DiscountCodeHolds($this->codes, $this->holder, 30, $clock),
            PriceCalculators::build(new FieldPriceRegistry(new ServiceLocator([])), new ConditionEvaluator(), $resolver, paymentSettings: $this->paymentSettings),
            new FormLocale(new LocaleSwitcher('en', []), new OneLanguage()),
        );
    }

    public function testSingleUseCodeIsStoredWithItsHolder(): void
    {
        $data = $this->processor->process($this->form, $this->typed('once'));

        self::assertSame([
            'code' => 'ONCE',
            'type' => 'percentage',
            'value' => 10,
            'hold' => 'visitor-a',
        ], $data['step'][DiscountResolver::SNAPSHOT] ?? null);
        self::assertArrayNotHasKey(DiscountResolver::CODE_FIELD, $data['step']);
    }

    public function testSharedCodeIsStoredWithoutHolder(): void
    {
        $data = $this->processor->process($this->form, $this->typed('spring'));

        self::assertSame([
            'code' => 'SPRING',
            'type' => 'percentage',
            'value' => 10,
        ], $data['step'][DiscountResolver::SNAPSHOT] ?? null);
    }

    public function testACodeThatNeedsALargerOrderIsRefusedWithTheAmountItCountsFrom(): void
    {
        $this->charge('49.99');

        try {
            $this->processor->process($this->form, $this->typed('from50'));
            self::fail('The order is too small for the code.');
        } catch (SubmittedDataRejected $exception) {
            self::assertSame(DiscountSnapshotProcessor::MINIMUM_MESSAGE, $exception->translationKey);
            self::assertSame([
                '%code%' => 'FROM50',
                '%minimum%' => '€50.00',
            ], $exception->parameters);
        }
    }

    public function testACodeWhoseAmountIsReachedIsStoredWithWhatItCovers(): void
    {
        $this->charge('50.00');

        $data = $this->processor->process($this->form, $this->typed('from50'));

        self::assertSame([
            'code' => 'FROM50',
            'type' => 'percentage',
            'value' => 10,
            'covers_surcharges' => false,
        ], $data['step'][DiscountResolver::SNAPSHOT] ?? null);
    }

    private function charge(string $amount): void
    {
        $this->paymentSettings->save($this->form, new PaymentSettings(fixedAmount: $amount)->withDiscountCodesEnabled(true));
    }

    public function testSecondVisitorWithTheSameSingleUseCodeIsRefused(): void
    {
        $this->processor->process($this->form, $this->typed('ONCE'));
        $this->holder->id = 'visitor-b';

        $this->expectException(SubmittedDataRejected::class);

        $this->processor->process($this->form, $this->typed('ONCE'));
    }

    public function testTypedCodeThatNoLongerWorksIsRefusedInsteadOfDropped(): void
    {
        $this->expectException(SubmittedDataRejected::class);

        $this->processor->process($this->form, $this->typed('UNKNOWN'));
    }

    public function testCodesAreIgnoredOnAFormWithoutDiscountCodes(): void
    {
        $this->paymentSettings->save($this->form, new PaymentSettings()->withDiscountCodesEnabled(false));

        self::assertSame([
            'step' => [
                'name' => 'Ann',
            ],
        ], $this->processor->process($this->form, $this->typed('UNKNOWN')));
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function typed(string $code): array
    {
        return [
            'step' => [
                'name' => 'Ann',
                DiscountResolver::CODE_FIELD => $code,
            ],
        ];
    }
}
