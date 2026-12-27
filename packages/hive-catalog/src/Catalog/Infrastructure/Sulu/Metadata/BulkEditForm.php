<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Metadata;

use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Bulk\BulkFields;
use Yiggle\Hive\Catalog\Application\Bulk\BulkOperations;
use Yiggle\Hive\Catalog\Application\Bulk\Message\StartBulkEditMessage;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormBuilder;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormInterface;
use Yiggle\Hive\Shared\Application\Admin\Settings\RequiredIf;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsField;

/**
 * *Change products*: the choice of operation, then the chosen operation's own fields. The value fields of
 * BulkFields::valuesOf() are added by BulkValueFields, which knows Sulu's form items.
 *
 * @internal
 */
final readonly class BulkEditForm implements AdminFormInterface
{
    public function __construct(
        private BulkOperations $operations,
    ) {
    }

    #[\Override]
    public static function key(): string
    {
        return CatalogAdminKeys::FORM_BULK_EDIT;
    }

    #[\Override]
    public function build(AdminFormBuilder $form): void
    {
        $choices = [];
        foreach ($this->operations->all() as $key => $operation) {
            $choices[$key] = $operation->label();
        }
        $form->singleSelect(StartBulkEditMessage::OPERATION, 'yiggle_hive.catalog.bulk.operation')->choices($choices)->required();
        foreach ($this->operations->all() as $key => $operation) {
            $section = $form->section($key)->visibleIf(self::chosen($key));
            $operation->fields(new BulkFields($section));
            foreach ($section->fields() as $field) {
                self::onlyFor($field, $key);
            }
        }
    }

    /**
     * Shown, and required when the operation asks it, only while its operation is chosen.
     */
    private static function onlyFor(SettingsField $field, string $key): void
    {
        $own = $field->visibleCondition();
        $field->visibleIf(self::chosen($key) . ($own === null ? '' : ' && (' . $own . ')'));
        if ($field->isRequired()) {
            RequiredIf::on($field, StartBulkEditMessage::OPERATION, $key);
        }
    }

    public static function chosen(string $key): string
    {
        return \sprintf("%s == '%s'", StartBulkEditMessage::OPERATION, $key);
    }
}
