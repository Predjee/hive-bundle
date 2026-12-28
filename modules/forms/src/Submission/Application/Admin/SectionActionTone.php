<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Admin;

/**
 * @api
 */
enum SectionActionTone: string
{
    case Default = 'default';
    /**
     * What an editor most likely came for; one per screen.
     */
    case Primary = 'primary';
    case Danger = 'danger';
}
