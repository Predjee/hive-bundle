<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Metadata;

use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormBuilder;

/**
 * The code, shown once it exists and never changed, and the key in another system.
 *
 * @internal
 */
final class AdvancedFields
{
    private const string LABEL = 'yiggle_hive.catalog.setup.';

    private function __construct()
    {
    }

    public static function add(AdminFormBuilder $form): void
    {
        $section = $form->section('advanced')->title(self::LABEL . 'advanced');
        $section->text('code', self::LABEL . 'code')->readOnly()->colspan(6)->visibleIf('id != null')->help(self::LABEL . 'code_info');
        $section->text('externalId', self::LABEL . 'external_id')->colspan(6)->help(self::LABEL . 'external_id_info');
    }
}
