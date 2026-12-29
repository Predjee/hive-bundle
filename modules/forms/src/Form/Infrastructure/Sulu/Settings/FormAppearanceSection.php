<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Infrastructure\Sulu\Settings;

use Yiggle\Hive\Form\Application\Admin\Settings\FormSettingsSectionInterface;
use Yiggle\Hive\Form\Application\Admin\Settings\FormSettingsSummaryInterface;
use Yiggle\Hive\Form\Application\Admin\Settings\FormSettingsTab;
use Yiggle\Hive\Form\Application\Admin\Settings\SettingsPayload;
use Yiggle\Hive\Form\Application\Admin\Settings\SettingsSummary;
use Yiggle\Hive\Form\Application\Validation\InvalidFormDefinition;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Repository\FormBrandRepositoryInterface;
use Yiggle\Hive\Shared\Application\Admin\Brand\HouseStyleLink;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsSectionBuilder;
use Yiggle\Hive\Shared\Application\Brand\BrandResolver;
use Yiggle\Hive\Shared\Application\Brand\ConfiguredBrand;
use Yiggle\Hive\Shared\Domain\Brand\BrandChannel;
use Yiggle\Hive\Shared\Domain\Brand\BrandColor;
use Yiggle\Hive\Shared\Domain\Brand\BrandColorRole;
use Yiggle\Hive\Shared\Domain\Brand\BrandContext;
use Yiggle\Hive\Shared\Domain\Brand\BrandLogo;
use Yiggle\Hive\Shared\Domain\Brand\InvalidBrand;

/**
 * The part of the house style one form may set for itself: its main colour and its logo, on the form, its mails and
 * nowhere else.
 *
 * @internal
 */
final readonly class FormAppearanceSection implements FormSettingsSectionInterface, FormSettingsSummaryInterface
{
    private const string COLOR = 'brandPrimaryColor';

    private const string LOGO = 'brandLogo';

    private const string LOOK = 'brandLook';

    private const string INHERITED_COLOR = 'brandPrimaryColorInherited';

    private const string HOUSE_STYLE_OPEN = 'appearanceHouseStyleOpen';

    private const string LABEL = 'yiggle_hive.form.settings.appearance.';

    public function __construct(
        private FormBrandRepositoryInterface $brands,
        private BrandResolver $houseStyle,
        private HouseStyleLink $link,
        private ConfiguredBrand $configured,
    ) {
    }

    #[\Override]
    public static function key(): string
    {
        return 'form.appearance';
    }

    #[\Override]
    public static function payloadKeys(): array
    {
        return [self::LOOK, self::COLOR, self::LOGO];
    }

    #[\Override]
    public function tab(): string
    {
        return FormSettingsTab::SETTINGS;
    }

    #[\Override]
    public function position(): int
    {
        return 450;
    }

    #[\Override]
    public function isAvailable(): bool
    {
        return true;
    }

    #[\Override]
    public function build(SettingsSectionBuilder $section): void
    {
        $section->colspan(6)->title(self::LABEL . 'title')
            ->help(self::LABEL . 'info');
        if ($this->configured->looks() !== []) {
            $section->singleSelect(self::LOOK, self::LABEL . 'look')
                ->help(self::LABEL . 'look_help')
                ->choices([
                    '' => self::LABEL . 'look_house_style',
                ] + $this->configured->looks());
        }
        $section->color(self::COLOR, self::LABEL . 'primary_color')
            ->param('inherited_from', self::INHERITED_COLOR)
            ->param('inherited_source', 'yiggle_hive.brand.house_style.inherited.house_style');
        $section->image(self::LOGO, self::LABEL . 'logo');
        $this->link->add($section, self::HOUSE_STYLE_OPEN);
    }

    #[\Override]
    public function read(FormInterface $form): array
    {
        $own = $this->brands->overridesOf($form);
        $logo = $own->logo?->mediaId;

        $houseStyle = $this->houseStyle->resolve(new BrandContext(BrandChannel::Form, formUuid: $form->getUuid(), look: $this->brands->lookOf($form)));

        return [
            self::INHERITED_COLOR => $houseStyle->colors->get(BrandColorRole::Primary)->hex,
            self::HOUSE_STYLE_OPEN => $this->link->canOpen(),
            self::LOOK => $this->brands->lookOf($form),
            self::COLOR => ($own->colors[BrandColorRole::Primary->value] ?? null)?->hex,
            self::LOGO => $logo === null ? null : [
                'id' => $logo,
            ],
        ];
    }

    #[\Override]
    public function write(FormInterface $form, array $payload): void
    {
        $values = new SettingsPayload($payload);
        $own = $this->brands->overridesOf($form);
        $color = $values->has(self::COLOR) ? self::color($values->string(self::COLOR)) : ($own->colors[BrandColorRole::Primary->value] ?? null);
        $logo = $values->has(self::LOGO) ? $values->object(self::LOGO)['id'] ?? null : $own->logo?->mediaId;

        $look = $values->stringOr(self::LOOK, $this->brands->lookOf($form));

        $this->brands->save($form, $color, \is_int($logo) && $logo > 0 ? BrandLogo::fromMedia($logo) : null, isset($this->configured->looks()[$look ?? '']) ? $look : null);
    }

    #[\Override]
    public function summary(FormInterface $form): SettingsSummary
    {
        $own = $this->brands->overridesOf($form);

        $look = $this->configured->looks()[$this->brands->lookOf($form) ?? ''] ?? null;
        if ($look !== null) {
            return new SettingsSummary(self::LABEL . 'summary_look', [
                'look' => $look,
            ]);
        }

        return new SettingsSummary(self::LABEL . 'summary', [
            'color' => isset($own->colors[BrandColorRole::Primary->value]) ? 'yes' : 'no',
            'logo' => $own->logo !== null ? 'yes' : 'no',
        ]);
    }

    private static function color(?string $hex): ?BrandColor
    {
        if ($hex === null || trim($hex) === '') {
            return null;
        }
        try {
            return BrandColor::fromHex($hex);
        } catch (InvalidBrand) {
            throw InvalidFormDefinition::forSetting(self::COLOR, self::LABEL . 'invalid_color');
        }
    }
}
