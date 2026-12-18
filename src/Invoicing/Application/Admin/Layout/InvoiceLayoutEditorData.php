<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Admin\Layout;

use Yiggle\Hive\Invoicing\Application\Layout\InvoiceBlockInterface;
use Yiggle\Hive\Invoicing\Application\Layout\InvoiceBlockRegistry;
use Yiggle\Hive\Invoicing\Application\Layout\InvoiceHouseStyle;
use Yiggle\Hive\Invoicing\Application\Layout\InvoiceZoneHeights;
use Yiggle\Hive\Invoicing\Application\Layout\StandardInvoiceLayout;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceInterface;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvalidInvoiceLayout;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceBodyMode;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayoutVersion;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceZone;
use Yiggle\Hive\Invoicing\Domain\Repository\InvoiceLayoutRepositoryInterface;
use Yiggle\Hive\Invoicing\Domain\Repository\InvoiceRepositoryInterface;
use Yiggle\Hive\Shared\Application\Admin\Brand\BrandAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsField;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsFieldOption;

/**
 * Everything the layout editor shows: the current version and the blocks, zones and choices it may use. Labels are
 * translation keys, domain `admin`.
 *
 * @internal
 */
final readonly class InvoiceLayoutEditorData
{
    private const string PREFIX = 'yiggle_hive.commerce.invoice_layout.';

    private const array SETTING_TYPES = [
        'single_select' => 'choice',
        'checkbox' => 'switch',
        'text_line' => 'text',
        'text_area' => 'long_text',
    ];

    public function __construct(
        private InvoiceLayoutRepositoryInterface $layouts,
        private InvoiceBlockRegistry $blocks,
        private InvoiceTextLocalesInterface $locales,
        private InvoiceRepositoryInterface $invoices,
        private InvoiceHouseStyle $houseStyle,
        private InvoiceZoneHeights $heights,
    ) {
    }

    /**
     * Before the first save the standard layout shows without a version, so reading never writes. `hasInvoice` tells
     * whether a preview with the latest invoice is possible.
     *
     * @return array<string, mixed>
     */
    public function of(bool $canEdit): array
    {
        $version = $this->layouts->findDefault()?->getCurrentVersion();

        return [
            'canEdit' => $canEdit,
            'hasInvoice' => $this->invoices->latest() instanceof InvoiceInterface,
            'layout' => $this->layout($version),
            'houseStyle' => $this->houseStyle($version),
            'locales' => $this->locales->locales(),
            'zones' => self::zones(),
            'blocks' => array_values(array_map(self::block(...), array_keys($this->blocks->all()), $this->blocks->all())),
            'bodyModes' => self::choices(InvoiceBodyMode::cases(), 'body_mode.'),
        ];
    }

    /**
     * `warnings` names the zones whose blocks likely take more room than the page gives them.
     *
     * @return array<string, mixed>
     */
    public function layout(?InvoiceLayoutVersion $version): array
    {
        $definition = $version?->definition() ?? StandardInvoiceLayout::definition();

        return [
            'definition' => $definition->toArray(),
            'warnings' => $this->heights->overflowing($definition),
            'hasLogo' => $version?->logo() !== null,
            'brand' => $version?->brand()->toArray(),
            'version' => $version instanceof InvoiceLayoutVersion ? [
                'number' => $version->getNumber(),
                'savedAt' => $version->getCreatedAt()->format(\DATE_ATOM),
            ] : null,
        ];
    }

    /**
     * The house style the next version takes, read-only here: it is changed on its own screen. `problem` names why it
     * cannot be published; `changed` says it differs from the published version.
     *
     * @return array{view: string, accent: string|null, body: string|null, heading: string|null, hasLogo: bool, problem: string|null, changed: bool}
     */
    private function houseStyle(?InvoiceLayoutVersion $version): array
    {
        try {
            $brand = $this->houseStyle->brand();
        } catch (InvalidInvoiceLayout $invalid) {
            return [
                'view' => BrandAdminKeys::VIEW,
                'accent' => null,
                'body' => null,
                'heading' => null,
                'hasLogo' => false,
                'problem' => $invalid->violations[0]->message ?? null,
                'changed' => false,
            ];
        }

        return [
            'view' => BrandAdminKeys::VIEW,
            'accent' => $brand->accent,
            'body' => $brand->body->family,
            'heading' => $brand->heading->family,
            'hasLogo' => $this->hasLogo(),
            'problem' => null,
            'changed' => $version instanceof InvoiceLayoutVersion && ! $version->brand()->equals($brand),
        ];
    }

    private function hasLogo(): bool
    {
        try {
            return $this->houseStyle->logo() !== null;
        } catch (InvalidInvoiceLayout) {
            return false;
        }
    }

    /**
     * @return list<array{key: string, label: string}>
     */
    private static function zones(): array
    {
        return array_map(
            static fn (InvoiceZone $zone): array => [
                'key' => $zone->value,
                'label' => $zone->label(),
            ],
            InvoiceZone::cases(),
        );
    }

    /**
     * @param list<\BackedEnum> $cases
     *
     * @return list<array{value: int|string, label: string}>
     */
    private static function choices(array $cases, string $prefix): array
    {
        return array_map(
            static fn (\BackedEnum $case): array => [
                'value' => $case->value,
                'label' => self::PREFIX . $prefix . $case->value,
            ],
            $cases,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private static function block(string $key, InvoiceBlockInterface $block): array
    {
        return [
            'key' => $key,
            'label' => $block->label(),
            'zones' => array_map(static fn (InvoiceZone $zone): string => $zone->value, $block->allowedZones()),
            'required' => $block->isRequired(),
            'settings' => array_map(self::setting(...), $block->settings()->fields()),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function setting(SettingsField $field): array
    {
        $choices = [];
        $default = null;
        foreach ($field->options() as $option) {
            if ($option->name === InvoiceBlockRegistry::CHOICES && $option->type === SettingsFieldOption::COLLECTION) {
                $choices = array_map(
                    static fn (array $entry): array => [
                        'value' => $entry['name'],
                        'label' => $entry['title'],
                    ],
                    $option->entries,
                );
            }
            if ($option->name === 'default_value') {
                $default = $option->value;
            }
        }

        return [
            'name' => $field->name(),
            'type' => self::SETTING_TYPES[$field->type()] ?? $field->type(),
            'label' => $field->label(),
            'choices' => $choices,
            'default' => $default,
        ];
    }
}
