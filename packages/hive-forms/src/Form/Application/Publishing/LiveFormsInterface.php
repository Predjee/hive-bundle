<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Publishing;

use Yiggle\Hive\Form\Domain\Model\FormInterface;

/**
 * Forms as visitors get them: as they were last put online.
 *
 * @api
 * @use-only
 */
interface LiveFormsInterface
{
    /**
     * Null for a form that is not online.
     */
    public function find(string $uuid): ?FormInterface;
}
