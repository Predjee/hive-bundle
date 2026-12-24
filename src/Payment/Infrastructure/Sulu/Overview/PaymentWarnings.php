<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Infrastructure\Sulu\Overview;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Yiggle\Hive\Form\Application\Admin\Overview\FormOverview;
use Yiggle\Hive\Form\Application\Admin\Overview\FormOverviewWarningsInterface;
use Yiggle\Hive\Form\Application\Admin\Overview\OverviewWarning;
use Yiggle\Hive\Form\Application\Admin\Settings\FormSettingsTab;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Payment\Application\Admin\PaymentAdminKeys;
use Yiggle\Hive\Payment\Application\FormCharges;
use Yiggle\Hive\Payment\Application\MissingFieldRoles;
use Yiggle\Hive\Payment\Application\PaymentProviderRegistryInterface;
use Yiggle\Hive\Payment\Domain\Model\PaymentMode;
use Yiggle\Hive\Payment\Domain\Repository\FormPaymentSettingsRepositoryInterface;

/**
 * Only for who may see the payment settings.
 *
 * @internal
 */
final readonly class PaymentWarnings implements FormOverviewWarningsInterface
{
    private const string PREFIX = 'yiggle_hive.form.overview.warnings.';

    public function __construct(
        private FormPaymentSettingsRepositoryInterface $paymentSettings,
        private PaymentProviderRegistryInterface $paymentProviders,
        private SecurityCheckerInterface $securityChecker,
        private FormCharges $charges,
        private MissingFieldRoles $missingRoles,
    ) {
    }

    #[\Override]
    public function warnings(FormInterface $form): array
    {
        if (! $this->securityChecker->hasPermission(PaymentAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)) {
            return [];
        }

        if (! $this->charges->costsMoney($form)) {
            return [];
        }

        $settings = $this->paymentSettings->settingsFor($form);
        $warnings = [];
        $provider = $settings->getPaymentProvider();
        if ($settings->getPaymentMode() === PaymentMode::Online && ($provider === null || ! \array_key_exists($provider, $this->paymentProviders->enabled()))) {
            $warnings[] = new OverviewWarning(self::PREFIX . 'no_provider', FormSettingsTab::PAYMENT, 'commerce.payment');
        }

        foreach ($this->missingRoles->of($form) as $role) {
            $warnings[] = new OverviewWarning(self::PREFIX . 'missing_role.' . $role->value, FormOverview::STEPS_TAB);
        }

        return $warnings;
    }
}
