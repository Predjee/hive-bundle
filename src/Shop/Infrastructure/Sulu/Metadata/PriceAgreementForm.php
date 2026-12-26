<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Sulu\Metadata;

use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormBuilder;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormInterface;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsBlockType;
use Yiggle\Hive\Shop\Application\Admin\ShopAdminKeys;

/**
 * With whom, on what, and what it costs then.
 *
 * @internal
 */
final readonly class PriceAgreementForm implements AdminFormInterface
{
    private const string LABEL = 'yiggle_hive.shop.agreement.';

    #[\Override]
    public static function key(): string
    {
        return ShopAdminKeys::RESOURCE_KEY_AGREEMENTS;
    }

    #[\Override]
    public function build(AdminFormBuilder $form): void
    {
        $form->text('name', self::LABEL . 'name')->required()->colspan(12)->help(self::LABEL . 'name_info');
        CoveringFormFields::build($form);
        $form->blocks('steps', self::LABEL . 'steps')->required()
            ->help(self::LABEL . 'steps_info')
            ->translatedParam('add_button_text', self::LABEL . 'add_step')
            ->blockType('step', self::LABEL . 'step', static function (SettingsBlockType $step): void {
                $step->preview('from', 'value');
                $step->number('from', self::LABEL . 'from')->colspan(6)->defaultValue(1)->param('min', 1);
                $step->text('value', self::LABEL . 'value')->colspan(6)->help(self::LABEL . 'value_info');
            });
        $form->switch('active', self::LABEL . 'active')->colspan(12)->param('default_value', true);
    }
}
