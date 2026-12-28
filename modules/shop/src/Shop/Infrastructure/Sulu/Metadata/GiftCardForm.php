<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Sulu\Metadata;

use Yiggle\Hive\Form\Domain\FieldType\AdminFieldTypeInterface;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormBuilder;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormInterface;
use Yiggle\Hive\Shared\Application\Money\SiteCurrency;
use Yiggle\Hive\Shop\Application\Admin\ShopAdminKeys;

/**
 * @internal
 */
final readonly class GiftCardForm implements AdminFormInterface
{
    private const string LABEL = 'yiggle_hive.shop.gift_card.';

    private const string IS_NEW = '!code';

    public function __construct(
        private SiteCurrency $site,
    ) {
    }

    #[\Override]
    public static function key(): string
    {
        return ShopAdminKeys::RESOURCE_KEY_GIFT_CARDS;
    }

    #[\Override]
    public function build(AdminFormBuilder $form): void
    {
        $form->field('code', AdminFieldTypeInterface::READ_ONLY_TEXT_TYPE, self::LABEL . 'code')->colspan(6)->visibleIf('!!code');
        $form->field('history', AdminFieldTypeInterface::READ_ONLY_TEXT_TYPE, self::LABEL . 'history.label')->colspan(6)->visibleIf('!!code');
        $form->field('amount', AdminFieldTypeInterface::MONEY_TYPE, self::LABEL . 'amount')->required()->colspan(6)->param('currency', $this->site->currency->code)->visibleIf(self::IS_NEW);
        $form->text('email', self::LABEL . 'email')->colspan(6)->help(self::LABEL . 'email_info')->visibleIf(self::IS_NEW);
        $form->dateTime('validUntil', self::LABEL . 'valid_until')->colspan(6)->help(self::LABEL . 'valid_until_info');
        $form->text('note', self::LABEL . 'note')->colspan(6)->help(self::LABEL . 'note_info');
        $form->switch('blocked', self::LABEL . 'blocked')->colspan(12)->help(self::LABEL . 'blocked_info')->visibleIf('!!code');
    }
}
