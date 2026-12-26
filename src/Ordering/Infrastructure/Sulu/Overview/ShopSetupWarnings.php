<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Infrastructure\Sulu\Overview;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Yiggle\Hive\Form\Application\Admin\Overview\FormOverviewWarningsInterface;
use Yiggle\Hive\Form\Application\Admin\Overview\OverviewWarning;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Ordering\Application\Admin\OrderingActivity;
use Yiggle\Hive\Ordering\Application\Admin\OrderingAdminKeys;
use Yiggle\Hive\Ordering\Application\Admin\Shop\FormShopSetup;
use Yiggle\Hive\Ordering\Application\Admin\Shop\ShopSettingsSummaries;
use Yiggle\Hive\Ordering\Application\Admin\Shop\ShopSetupIssue;

/**
 * Only for who may see the shop settings.
 *
 * @internal
 */
final readonly class ShopSetupWarnings implements FormOverviewWarningsInterface
{
    private const string PREFIX = 'yiggle_hive.form.overview.warnings.shop.';

    public function __construct(
        private FormShopSetup $setup,
        private SecurityCheckerInterface $securityChecker,
        private RequestStack $requestStack,
    ) {
    }

    #[\Override]
    public function warnings(FormInterface $form): array
    {
        if (! $this->securityChecker->hasPermission(OrderingAdminKeys::SHOP_SETTINGS_SECURITY_CONTEXT, PermissionTypes::VIEW)) {
            return [];
        }
        return array_map($this->warning(...), $this->setup->issues($form));
    }

    private function warning(ShopSetupIssue $issue): OverviewWarning
    {
        $section = $issue->type === ShopSetupIssue::MISSING_DETAILS ? ShopSettingsSummaries::BUSINESS : ShopSettingsSummaries::TAX;
        $parameters = match ($issue->type) {
            ShopSetupIssue::MISSING_DETAILS => [
                'count' => \count($issue->settings),
            ],
            ShopSetupIssue::OFFICIAL_RATES_DIFFER => [
                'count' => $issue->count ?? 0,
            ],
            default => array_filter([
                'category' => $issue->rate?->category->value,
                'rate' => $issue->rate?->rate,
                'other' => $issue->rate?->otherRate,
                'date' => $issue->rate?->date === null ? null : $this->date($issue->rate->date),
            ], static fn (?string $value): bool => $value !== null),
        };

        return new OverviewWarning(self::PREFIX . $issue->type, OrderingAdminKeys::OVERVIEW_TAB_SHOP_SETTINGS, $section, $parameters, OrderingAdminKeys::SHOP_SETTINGS_VIEW . '.details', [
            'id' => OrderingActivity::SHOP_SETTINGS_ID,
        ]);
    }

    private function date(\DateTimeImmutable $date): string
    {
        $locale = $this->requestStack->getCurrentRequest()?->getLocale() ?? \Locale::getDefault();
        $formatted = new \IntlDateFormatter($locale, \IntlDateFormatter::LONG, \IntlDateFormatter::NONE, $date->getTimezone())->format($date);

        return \is_string($formatted) ? $formatted : $date->format('Y-m-d');
    }
}
