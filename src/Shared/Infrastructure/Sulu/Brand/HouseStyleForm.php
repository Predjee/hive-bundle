<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Sulu\Brand;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Shared\Application\Admin\Brand\BrandAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\Brand\HouseStyleFields;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormBuilder;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormInterface;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsField;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsSectionBuilder;
use Yiggle\Hive\Shared\Domain\Brand\BrandColorRole;
use Yiggle\Hive\Shared\Domain\Brand\BrandRadius;

/**
 * @internal
 */
final readonly class HouseStyleForm implements AdminFormInterface
{
    private const string LABEL = 'yiggle_hive.brand.house_style.';

    public function __construct(
        #[Autowire('%yiggle_hive.commerce.enabled%')]
        private bool $invoices = false,
        #[Autowire('%yiggle_hive.catalog.enabled%')]
        private bool $shop = false,
    ) {
    }

    #[\Override]
    public static function key(): string
    {
        return BrandAdminKeys::FORM_KEY;
    }

    #[\Override]
    public function build(AdminFormBuilder $form): void
    {
        $form->section('preview')
            ->title(self::LABEL . 'preview.title')
            ->help(self::LABEL . 'preview.info')
            ->field('preview', 'hive_brand_preview')
            ->param('invoices', $this->invoices)
            ->param('shop', $this->shop);
        $this->colors($form->section('colors'));
        $this->typography($form->section('typography'));
        $this->corners($form->section('corners'));
        $form->section('logo')
            ->title(self::LABEL . 'logo.title')
            ->help(self::LABEL . 'logo.info')
            ->image(HouseStyleFields::LOGO, self::LABEL . 'logo.image');
    }

    private function colors(SettingsSectionBuilder $colors): void
    {
        $colors->title(self::LABEL . 'colors.title')->help(self::LABEL . 'colors.info');
        foreach (BrandColorRole::cases() as $role) {
            self::inherited($colors->color(HouseStyleFields::colorField($role), self::LABEL . 'colors.' . $role->value)->colspan(4));
        }
    }

    private function typography(SettingsSectionBuilder $typography): void
    {
        $typography->title(self::LABEL . 'typography.title')->help(self::LABEL . 'typography.info');
        foreach ([
            HouseStyleFields::BODY_FONT => 'body',
            HouseStyleFields::HEADING_FONT => 'heading',
        ] as $field => $label) {
            self::inherited($typography->singleSelect($field, self::LABEL . 'typography.' . $label)->colspan(6)
                ->choicesFrom(BrandFontValuesProvider::class));
        }
    }

    /**
     * An empty field shows what the website sets beneath the house style, from the preview data the screen loads.
     */
    private static function inherited(SettingsField $field): void
    {
        $field->param('inherited_from', '_preview.beneath.' . $field->name())
            ->param('inherited_source', self::LABEL . 'inherited.website');
    }

    private function corners(SettingsSectionBuilder $corners): void
    {
        $corners->title(self::LABEL . 'corners.title')->help(self::LABEL . 'corners.info');
        foreach (BrandRadius::cases() as $radius) {
            self::inherited($corners->number(HouseStyleFields::radiusField($radius), self::LABEL . 'corners.' . $radius->value)->colspan(4)
                ->param('min', 0)
                ->param('max', BrandRadius::MAX_PIXELS)
                ->param('inherited_unit', 'px'));
        }
    }
}
