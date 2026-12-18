<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Infrastructure\Sulu\Settings;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Yiggle\Hive\Form\Application\Admin\Settings\FormSettingsSummaryInterface;
use Yiggle\Hive\Form\Application\Admin\Settings\FormSettingsTab;
use Yiggle\Hive\Form\Application\Admin\Settings\SecuredFormSettingsSectionInterface;
use Yiggle\Hive\Form\Application\Admin\Settings\SettingsSummary;
use Yiggle\Hive\Form\Application\Validation\InvalidFormDefinition;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceMode;
use Yiggle\Hive\Invoicing\Domain\Model\PaymentRequest;
use Yiggle\Hive\Invoicing\Domain\Repository\FormInvoiceSettingsRepositoryInterface;
use Yiggle\Hive\Ordering\Application\Admin\OrderingAdminKeys;
use Yiggle\Hive\Ordering\Application\Admin\Shop\ShopSettingsSummaries;
use Yiggle\Hive\Ordering\Domain\Repository\ShopSettingsRepositoryInterface;
use Yiggle\Hive\Payment\Application\Admin\PaymentAdminKeys;
use Yiggle\Hive\Payment\Infrastructure\Sulu\Settings\PaymentConditions;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsSectionBuilder;

/**
 * It cannot be turned on while the business details are incomplete; the editor gets the reason and a link to the shop
 * settings, or whom to ask without access to them.
 *
 * @internal
 */
final readonly class InvoiceSection implements SecuredFormSettingsSectionInterface, FormSettingsSummaryInterface
{
    private const string PREFIX = 'yiggle_hive.commerce.invoices.';

    private const string MODE = 'invoiceMode';

    private const string TERM = 'paymentTermDays';

    public function __construct(
        private FormInvoiceSettingsRepositoryInterface $settings,
        private ShopSettingsRepositoryInterface $shopSettings,
        private ?SecurityCheckerInterface $securityChecker = null,
    ) {
    }

    #[\Override]
    public function securityContext(): string
    {
        return PaymentAdminKeys::SECURITY_CONTEXT;
    }

    #[\Override]
    public static function key(): string
    {
        return 'commerce.invoices';
    }

    #[\Override]
    public static function payloadKeys(): array
    {
        return [self::MODE, self::TERM];
    }

    #[\Override]
    public function tab(): string
    {
        return FormSettingsTab::PAYMENT;
    }

    #[\Override]
    public function position(): int
    {
        return 160;
    }

    #[\Override]
    public function isAvailable(): bool
    {
        return true;
    }

    #[\Override]
    public function build(SettingsSectionBuilder $section): void
    {
        $paying = PaymentConditions::COSTS_MONEY;
        $section->title(self::PREFIX . 'title')
            ->help(self::PREFIX . 'info');
        $section->singleSelect(self::MODE, self::PREFIX . 'send')->required()->colspan(6)
            ->visibleIf($paying)
            ->disabledIf('invoicesBlocked == true')
            ->defaultValue(InvoiceMode::Off->value)
            ->choices([
                InvoiceMode::Off->value => self::PREFIX . 'send_off',
                InvoiceMode::OnPayment->value => self::PREFIX . 'send_on_payment',
                InvoiceMode::OnPlacement->value => self::PREFIX . 'send_on_placement',
            ]);
        $section->number(self::TERM, self::PREFIX . 'payment_term')->colspan(6)
            ->visibleIf(\sprintf('%s && %s == "%s"', $paying, self::MODE, InvoiceMode::OnPlacement->value))
            ->help(self::PREFIX . 'payment_term_info')
            ->param('min', 0)
            ->param('max', PaymentRequest::MAX_TERM_DAYS);
        $section->field('invoicesBlockedLink', 'hive_view_link')->colspan(6)
            ->visibleIf($paying . ' && invoicesBlocked == true && shopSettingsOpen == true')
            ->help(self::PREFIX . 'blocked')
            ->param('view', OrderingAdminKeys::SHOP_SETTINGS_VIEW)
            ->param('label', self::PREFIX . 'complete_details');
        // Without a view the link renders nothing, so only its help says whom to ask.
        $section->field('invoicesBlockedNote', 'hive_view_link')->colspan(6)
            ->visibleIf($paying . ' && invoicesBlocked == true && shopSettingsOpen == false')
            ->help(self::PREFIX . 'blocked_ask');
    }

    #[\Override]
    public function read(FormInterface $form): array
    {
        return [
            self::MODE => $this->settings->modeOf($form)->value,
            self::TERM => $this->settings->paymentTermOf($form),
            'invoicesBlocked' => $this->blocked(),
            'shopSettingsOpen' => $this->securityChecker?->hasPermission(OrderingAdminKeys::SHOP_SETTINGS_SECURITY_CONTEXT, PermissionTypes::VIEW) ?? true,
        ];
    }

    #[\Override]
    public function summary(FormInterface $form): SettingsSummary
    {
        return new SettingsSummary(self::PREFIX . 'summary', [
            'mode' => $this->settings->modeOf($form)->value,
        ]);
    }

    /**
     * A missing or unknown answer keeps what is stored. A form that already sends invoices keeps doing so, so its other
     * payment settings can still be saved.
     */
    #[\Override]
    public function write(FormInterface $form, array $payload): void
    {
        $stored = $this->settings->modeOf($form);
        $mode = (\is_string($payload[self::MODE] ?? null) ? InvoiceMode::tryFrom($payload[self::MODE]) : null) ?? $stored;
        if ($mode !== $stored && $mode->sendsInvoices() && $this->blocked()) {
            throw InvalidFormDefinition::forSetting(self::MODE, self::PREFIX . 'blocked');
        }
        $term = \array_key_exists(self::TERM, $payload) ? self::term($payload[self::TERM]) : $this->settings->paymentTermOf($form);
        if ($mode === $stored && $term === $this->settings->paymentTermOf($form)) {
            return;
        }

        $this->settings->save($form, $mode, $term);
    }

    private static function term(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }
        $days = filter_var($value, \FILTER_VALIDATE_INT);
        if ($days === false || $days < 0 || $days > PaymentRequest::MAX_TERM_DAYS) {
            throw InvalidFormDefinition::forSetting(self::TERM, self::PREFIX . 'payment_term_invalid');
        }

        return $days;
    }

    private function blocked(): bool
    {
        $shop = $this->shopSettings->find();

        return $shop === null || ShopSettingsSummaries::missingDetails($shop) !== [];
    }
}
