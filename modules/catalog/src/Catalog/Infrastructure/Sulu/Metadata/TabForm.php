<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Metadata;

use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormBuilder;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormInterface;

/**
 * @internal
 */
final readonly class TabForm implements AdminFormInterface
{
    private const string LABEL = 'yiggle_hive.catalog.setup.';

    #[\Override]
    public static function key(): string
    {
        return CatalogAdminKeys::RESOURCE_KEY_TABS;
    }

    #[\Override]
    public function build(AdminFormBuilder $form): void
    {
        $form->text('label', self::LABEL . 'tab_label')->required()->colspan(8);
        $form->number('position', self::LABEL . 'position')->colspan(4)->param('min', 0);
        AdvancedFields::add($form);
    }
}
