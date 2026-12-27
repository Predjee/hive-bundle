<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Sulu\Metadata;

use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormBuilder;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormInterface;
use Yiggle\Hive\Shop\Application\Admin\ShopAdminKeys;

/**
 * @internal
 */
final readonly class PromotionForm implements AdminFormInterface
{
    private const string LABEL = 'yiggle_hive.shop.promotion.';

    #[\Override]
    public static function key(): string
    {
        return ShopAdminKeys::RESOURCE_KEY_PROMOTIONS;
    }

    #[\Override]
    public function build(AdminFormBuilder $form): void
    {
        $form->text('name', self::LABEL . 'name')->required()->colspan(12)->help(self::LABEL . 'name_info');
        $form->number('every', self::LABEL . 'every')->required()->colspan(6)->defaultValue(3)->param('min', 2)->param('max', 100)->help(self::LABEL . 'every_info');
        $form->number('percent', self::LABEL . 'percent')->required()->colspan(6)->defaultValue(100)->param('min', 1)->param('max', 100)->help(self::LABEL . 'percent_info');
        CoveringFormFields::build($form);
        $form->dateTime('startsAt', self::LABEL . 'starts_at')->colspan(6)->help(self::LABEL . 'starts_at_info');
        $form->dateTime('endsAt', self::LABEL . 'ends_at')->colspan(6);
        $form->switch('active', self::LABEL . 'active')->colspan(12)->param('default_value', true);
    }
}
