<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Checkout;

use Yiggle\Hive\Form\Application\Kind\AsFormKind;
use Yiggle\Hive\Form\Application\Kind\FormKindDefaultsInterface;
use Yiggle\Hive\Form\Application\Kind\FormKindMailsInterface;
use Yiggle\Hive\Form\Application\Kind\FormKindNavigation;
use Yiggle\Hive\Form\Application\Kind\FormKindWithOwnSubmissionsInterface;
use Yiggle\Hive\Form\Application\Kind\FormKindWithScreenInterface;
use Yiggle\Hive\Form\Application\Kind\RequiredStep;
use Yiggle\Hive\Form\Application\Kind\StarterField;
use Yiggle\Hive\Form\Application\Kind\StarterPlacement;
use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Form\Domain\FieldType\FieldRole;
use Yiggle\Hive\Ordering\Application\Business\BusinessProfileInterface;
use Yiggle\Hive\Shop\Application\Delivery\DeliveryOptions;
use Yiggle\Hive\Tax\Domain\Model\SalesRegion;

/**
 * The form a cart is ordered with. A new one works as it is: it asks what the shop settings need and nothing more, and
 * the editor adds questions in the form builder.
 *
 * @internal
 */
#[AsFormKind(self::KEY)]
final readonly class CheckoutFormKind implements FormKindDefaultsInterface, FormKindMailsInterface, FormKindWithOwnSubmissionsInterface, FormKindWithScreenInterface
{
    /**
     * What an editor sets here; what came in is under *Orders*.
     */
    public const array TABS = ['steps', 'payment', 'email', 'details'];

    public const string KEY = 'checkout';

    private const string CUSTOMER = 'customer';

    private const string ORDER = 'order';

    private const string WORDS = 'yiggle_hive.shop.checkout.';

    private const string LABELS = 'yiggle_hive.shop.checkout.field.';

    private const string DELIVER_ELSEWHERE = 'deliver_elsewhere';

    public function __construct(
        private BusinessProfileInterface $business,
    ) {
    }

    #[\Override]
    public function label(): string
    {
        return 'yiggle_hive.shop.checkout.navigation';
    }

    #[\Override]
    public function fieldTypes(): ?array
    {
        return null;
    }

    #[\Override]
    public function requiredSteps(): array
    {
        return [
            new RequiredStep(self::CUSTOMER, 'Your details', 'yiggle_hive.shop.checkout.step.customer'),
            new RequiredStep(self::ORDER, 'Your order', 'yiggle_hive.shop.checkout.step.order'),
        ];
    }

    #[\Override]
    public function navigation(): FormKindNavigation
    {
        return new FormKindNavigation($this->label(), inMenu: false, emptyTitle: 'yiggle_hive.shop.checkout.empty', emptyText: 'yiggle_hive.shop.checkout.empty_next');
    }

    #[\Override]
    public function submitLabel(): string
    {
        return 'yiggle_hive.shop.checkout.order_and_pay';
    }

    #[\Override]
    public function startOverLabel(): string
    {
        return 'yiggle_hive.shop.checkout.change_order';
    }

    #[\Override]
    public function successText(): string
    {
        return 'yiggle_hive.shop.checkout.ordered';
    }

    #[\Override]
    public function customerMailSubject(): string
    {
        return self::WORDS . 'mail.customer_subject';
    }

    #[\Override]
    public function customerMailText(): string
    {
        return self::WORDS . 'mail.customer_text';
    }

    #[\Override]
    public function organisationMailSubject(): string
    {
        return self::WORDS . 'mail.organisation_subject';
    }

    #[\Override]
    public function submissionName(): string
    {
        return self::WORDS . 'submission_name';
    }

    #[\Override]
    public function submissionPath(): string
    {
        return '/shop/orders?order=%submission%';
    }

    #[\Override]
    public function mailsFromTheStart(): array
    {
        return ['payment_refunded', 'registration_cancelled'];
    }

    #[\Override]
    public function starterFields(): array
    {
        $abroad = $this->business->salesRegion() === SalesRegion::Abroad;

        return [
            self::text(FieldRole::FirstName, 6),
            self::text(FieldRole::LastName, 6),
            new StarterField(self::CUSTOMER, 'email', CoreFieldType::EMAIL, self::LABELS . 'email', new StarterPlacement(true, 6)),
            new StarterField(self::CUSTOMER, 'phone', CoreFieldType::TEL, self::LABELS . 'phone', new StarterPlacement(width: 6)),
            ...($this->business->buyers()->includesBusinesses() ? [
                self::text(FieldRole::CompanyName, 6, false),
                self::text(FieldRole::TaxId, 6, false),
            ] : []),
            self::text(FieldRole::BillingStreet, 12),
            self::text(FieldRole::BillingPostalCode, 6),
            self::text(FieldRole::BillingCity, 6),
            ...($abroad ? [self::country(FieldRole::BillingCountry)] : []),
            new StarterField(self::CUSTOMER, self::DELIVER_ELSEWHERE, CoreFieldType::CHECKBOX, self::LABELS . self::DELIVER_ELSEWHERE),
            self::text(FieldRole::DeliveryName, 12, elsewhere: true),
            self::text(FieldRole::DeliveryStreet, 12, elsewhere: true),
            self::text(FieldRole::DeliveryPostalCode, 6, elsewhere: true),
            self::text(FieldRole::DeliveryCity, 6, elsewhere: true),
            ...($abroad ? [self::country(FieldRole::DeliveryCountry, true)] : []),
            ...self::orderFields(),
        ];
    }

    /**
     * @return list<StarterField>
     */
    private static function orderFields(): array
    {
        return [
            new StarterField(self::ORDER, 'delivery', CoreFieldType::CHOICE_WITH_PRICE, self::LABELS . 'delivery', new StarterPlacement(true), [
                'optionSource' => DeliveryOptions::SOURCE,
                'presentation' => 'radio',
            ]),
            new StarterField(self::ORDER, 'remarks', CoreFieldType::TEXTAREA, self::LABELS . 'remarks'),
            new StarterField(self::ORDER, 'terms', CoreFieldType::CONSENT, self::LABELS . 'terms', new StarterPlacement(true)),
        ];
    }

    private static function text(FieldRole $role, int $width, bool $required = true, bool $elsewhere = false): StarterField
    {
        return self::ofRole($role, CoreFieldType::TEXT, $width, $required, $elsewhere);
    }

    private static function country(FieldRole $role, bool $elsewhere = false): StarterField
    {
        return self::ofRole($role, CoreFieldType::COUNTRY, 12, true, $elsewhere);
    }

    private static function ofRole(FieldRole $role, string $type, int $width, bool $required, bool $elsewhere): StarterField
    {
        return new StarterField(self::CUSTOMER, $role->value, $type, self::LABELS . $role->value, new StarterPlacement($required, $width, $elsewhere ? self::DELIVER_ELSEWHERE : null), [
            'role' => $role->value,
        ]);
    }

    #[\Override]
    public function screenTabs(): array
    {
        return self::TABS;
    }
}
