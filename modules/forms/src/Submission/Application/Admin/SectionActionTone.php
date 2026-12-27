<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Admin;

/**
 * @api
 */
enum SectionActionTone: string
{
    case Default = 'default';
    case Danger = 'danger';
}
