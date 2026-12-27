<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Sulu\Metadata;

use Yiggle\Hive\Form\Domain\FieldType\AdminFieldTypeInterface;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormBuilder;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormInterface;
use Yiggle\Hive\Shop\Application\Admin\ShopAdminKeys;
use Yiggle\Hive\Shop\Domain\ReviewState;

/**
 * @internal
 */
final readonly class ReviewForm implements AdminFormInterface
{
    private const string LABEL = 'yiggle_hive.shop.review.';

    #[\Override]
    public static function key(): string
    {
        return ShopAdminKeys::RESOURCE_KEY_REVIEWS;
    }

    #[\Override]
    public function build(AdminFormBuilder $form): void
    {
        $form->field('review', AdminFieldTypeInterface::READ_ONLY_TEXT_TYPE, self::LABEL . 'review')->colspan(12);
        $form->singleSelect('state', self::LABEL . 'state.label')->colspan(6)->help(self::LABEL . 'state.info')->choices([
            ReviewState::Waiting->value => self::LABEL . 'state.undecided',
            ReviewState::Shown->value => self::LABEL . 'state.show',
            ReviewState::Hidden->value => self::LABEL . 'state.hide',
        ]);
        $form->textArea('answer', self::LABEL . 'answer')->colspan(12)->help(self::LABEL . 'answer_info');
    }
}
