<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Admin\Layout;

use Yiggle\Hive\Form\Application\Admin\Settings\SettingsField;
use Yiggle\Hive\Form\Application\Admin\Settings\SettingsFieldOption;
use Yiggle\Hive\Invoicing\Application\Layout\InvoiceBlockInterface;
use Yiggle\Hive\Invoicing\Application\Layout\InvoiceBlockRegistry;
use Yiggle\Hive\Invoicing\Application\Layout\StandardInvoiceLayout;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceBodyMode;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceFont;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayoutVersion;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceZone;
use Yiggle\Hive\Invoicing\Domain\Repository\InvoiceLayoutRepositoryInterface;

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
    ) {
    }

    /**
     * Before the first save the standard layout shows without a version, so reading never writes.
     *
     * @return array<string, mixed>
     */
    public function of(bool $canEdit): array
    {
        return [
            'canEdit' => $canEdit,
            'layout' => self::layout($this->layouts->findDefault()?->getCurrentVersion()),
            'locales' => $this->locales->locales(),
            'zones' => array_map(
                static fn (InvoiceZone $zone): array => [
                    'key' => $zone->value,
                    'label' => $zone->label(),
                ],
                InvoiceZone::cases(),
            ),
            'blocks' => array_values(array_map(
                self::block(...),
                array_keys($this->blocks->all()),
                $this->blocks->all(),
            )),
            'fonts' => array_map(
                static fn (InvoiceFont $font): array => [
                    'value' => $font->value,
                    'label' => self::PREFIX . 'font.' . $font->value,
                ],
                InvoiceFont::cases(),
            ),
            'bodyModes' => array_map(
                static fn (InvoiceBodyMode $mode): array => [
                    'value' => $mode->value,
                    'label' => self::PREFIX . 'body_mode.' . $mode->value,
                ],
                InvoiceBodyMode::cases(),
            ),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function layout(?InvoiceLayoutVersion $version): array
    {
        return [
            'definition' => ($version?->definition() ?? StandardInvoiceLayout::definition())->toArray(),
            'hasLogo' => $version?->logo() !== null,
            'version' => $version instanceof InvoiceLayoutVersion ? [
                'number' => $version->getNumber(),
                'savedAt' => $version->getCreatedAt()->format(\DATE_ATOM),
            ] : null,
        ];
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
