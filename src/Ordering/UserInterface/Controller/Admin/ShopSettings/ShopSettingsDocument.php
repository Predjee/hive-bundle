<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\UserInterface\Controller\Admin\ShopSettings;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Yiggle\Hive\Form\Application\Admin\Settings\FormSettingsSections;
use Yiggle\Hive\Form\Application\Admin\Settings\SettingsSummary;
use Yiggle\Hive\Ordering\Application\Admin\OrderingActivity;
use Yiggle\Hive\Ordering\Application\Admin\OrderingAdminKeys;
use Yiggle\Hive\Ordering\Application\Admin\Shop\ShopSettingsDataMapper;
use Yiggle\Hive\Ordering\Application\Admin\Shop\ShopSettingsSummaries;
use Yiggle\Hive\Ordering\Domain\Model\ShopSettings;
use Yiggle\Hive\Ordering\Domain\Repository\ShopSettingsRepositoryInterface;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsConditions;

/**
 * The shop settings as the admin edits them; who may only view them gets every section read-only.
 *
 * @internal
 */
final readonly class ShopSettingsDocument
{
    public function __construct(
        private ShopSettingsRepositoryInterface $settings,
        private ShopSettingsDataMapper $mapper,
        private ShopSettingsSummaries $summaries,
        private ShopSettingsFacts $facts,
        private SecurityCheckerInterface $securityChecker,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function current(string $locale): array
    {
        return $this->of($this->settings->find() ?? new ShopSettings(), $locale);
    }

    /**
     * @return array<string, mixed>
     */
    public function of(ShopSettings $settings, string $locale): array
    {
        $canEdit = $this->securityChecker->hasPermission(OrderingAdminKeys::SHOP_SETTINGS_SECURITY_CONTEXT, PermissionTypes::EDIT);

        return [
            'id' => OrderingActivity::SHOP_SETTINGS_ID,
            ...$this->mapper->read($settings),
            ...$this->facts->toArray(),
            FormSettingsSections::SUMMARIES_KEY => array_map(
                static fn (SettingsSummary $summary): array => [
                    'key' => $summary->key,
                    'parameters' => (object) $summary->parameters,
                ],
                $this->summaries->of($settings, $locale),
            ),
            SettingsConditions::READ_ONLY_KEY => $canEdit ? [] : ShopSettingsSummaries::SECTIONS,
        ];
    }
}
