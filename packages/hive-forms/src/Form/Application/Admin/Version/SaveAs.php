<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Admin\Version;

/**
 * What a save does with the steps of a form that is online. The values are those Sulu sends as `action`.
 *
 * @internal
 */
enum SaveAs: string
{
    case Draft = 'draft';

    case Publish = 'publish';
}
