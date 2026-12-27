<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Metadata;

use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormBuilder;

/**
 * What only a developer looks up: the code, and the key in another system. Neither is typed here, so an editor sees them only
 * when there is something to see.
 *
 * @internal
 */
final class AdvancedFields
{
    private const string LABEL = 'yiggle_hive.catalog.setup.';

    private function __construct()
    {
    }

    public static function add(AdminFormBuilder $form, bool $hasCode = true): void
    {
        $section = $form->section('advanced')->title(self::LABEL . 'advanced')->visibleIf($hasCode ? '!!code || !!externalId' : '!!externalId');
        if ($hasCode) {
            $section->text('code', self::LABEL . 'code')->readOnly()->colspan(6)->visibleIf('!!code')->help(self::LABEL . 'code_info');
        }
        $section->text('externalId', self::LABEL . 'external_id')->readOnly()->colspan(6)->visibleIf('!!externalId')->help(self::LABEL . 'external_id_info');
    }
}
