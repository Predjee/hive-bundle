<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Infrastructure\Mollie;

use Mollie\Api\Http\Data\Address;
use Mollie\Api\Http\Data\DataCollection;
use Mollie\Api\Http\Data\Money;
use Mollie\Api\Http\Data\OrderLine;
use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Model\StepField;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineInterface;
use Yiggle\Hive\Ordering\Domain\Model\Shop\BusinessDetails;
use Yiggle\Hive\Ordering\Domain\Repository\OrderRepositoryInterface;
use Yiggle\Hive\Ordering\Domain\Repository\ShopSettingsRepositoryInterface;
use Yiggle\Hive\Shared\Domain\Money\Currency;
use Yiggle\Hive\Shared\Domain\Tax\TaxDecision;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * What was bought and by whom, as Mollie wants to know before it offers to pay later, such as Klarna, Billie and in3.
 *
 * @internal
 */
final readonly class MollieOrderDetails
{
    public function __construct(
        private OrderRepositoryInterface $orders,
        private ShopSettingsRepositoryInterface $settings,
    ) {
    }

    /**
     * Null when the payment is not for a whole order, or the form does not ask a full address and an email address.
     *
     * @return array{lines: DataCollection<OrderLine>, billing: Address, shipping: ?Address}|null
     */
    public function of(SubmissionInterface $submission, int $amountMinor): ?array
    {
        $order = $this->orders->findBySubmission($submission);
        if ($order === null || $order->getTotal()->minor !== $amountMinor) {
            return null;
        }
        $email = self::email($submission->answeredForm(), $submission->getData());
        $billing = $this->billing($order, $email);

        return $billing === null ? null : [
            'lines' => new DataCollection(array_map(static fn (OrderLineInterface $line): OrderLine => self::line($line, $order->getCurrency()), array_values([...$order->getLines()]))),
            'billing' => $billing,
            'shipping' => $this->shipping($order, $email),
        ];
    }

    /**
     * Prices with tax. A line whose units do not each cost whole cents is one unit that names their number.
     */
    private static function line(OrderLineInterface $line, string $code): OrderLine
    {
        $currency = Currency::of($code);
        $gross = $line->getGrossMinor();
        $quantity = $gross % $line->getQuantity() === 0 ? $line->getQuantity() : 1;
        $rate = $line->getTaxDecision()?->ratePpm;
        $money = static fn (int $minor): Money => new Money(currency: $code, value: $currency->toDecimal($minor));

        return new OrderLine(
            mb_substr($quantity === $line->getQuantity() ? $line->getLabel() : $line->getQuantity() . ' × ' . $line->getLabel(), 0, 255),
            $quantity,
            $money(intdiv($gross, $quantity)),
            $money($gross),
            $gross < 0 ? 'discount' : null,
            vatRate: $rate === null ? null : number_format($rate / TaxDecision::PPM_PER_PERCENT, 2, '.', ''),
            // By Mollie's own sum, which refuses a line that differs by a cent.
            vatAmount: $rate === null ? null : $money((int) round($gross * $rate / (TaxDecision::MAX_RATE_PPM + $rate))),
        );
    }

    private function billing(OrderInterface $order, ?string $email): ?Address
    {
        $billing = Order::of($order)->getBilling();

        return $this->address([$billing->name, $billing->street, $billing->postalCode, $billing->city], $order->getCustomer()->country, $email, $order->getCustomer()->companyName);
    }

    private function shipping(OrderInterface $order, ?string $email): ?Address
    {
        $delivery = $order->getDeliveryAddress();
        $name = $delivery->name ?? Order::of($order)->getBilling()->name;

        return $delivery === null ? null : $this->address([$name, $delivery->street, $delivery->postalCode, $delivery->city], $delivery->country, $email);
    }

    /**
     * @param array{?string, ?string, ?string, ?string} $parts name, street, postal code and city
     */
    private function address(array $parts, ?string $country, ?string $email, ?string $company = null): ?Address
    {
        [$name, $street, $postalCode, $city] = $parts;
        if ($name === null || $street === null || $postalCode === null || $city === null || $email === null) {
            return null;
        }
        $names = explode(' ', trim($name), 2);

        return new Address(
            givenName: $names[0],
            familyName: $names[1] ?? $names[0],
            organizationName: $company,
            streetAndNumber: $street,
            postalCode: $postalCode,
            email: $email,
            city: $city,
            country: $country ?? $this->settings->find()?->business()->country() ?? BusinessDetails::DEFAULT_COUNTRY,
        );
    }

    /**
     * @param array<string, mixed> $answers per step uuid
     */
    private static function email(FormInterface $form, array $answers): ?string
    {
        foreach ($form->getSteps() as $step) {
            $field = array_find($step->getStepFields(), static fn (StepField $stepField): bool => $stepField->getField()->getType() === CoreFieldType::EMAIL);
            $given = $answers[$step->getUuid()] ?? null;
            $email = $field === null || ! \is_array($given) ? null : $given[$field->getField()->getName()] ?? null;
            if (\is_string($email) && $email !== '') {
                return $email;
            }
        }

        return null;
    }
}
