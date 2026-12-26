<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Admin\Overview;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Yiggle\Hive\Form\Domain\Model\FormInterface;

/**
 * What *Needs your attention* on a form's overview says. Answer only what the current user may see. Autoconfigured.
 *
 * @api
 */
#[AutoconfigureTag(self::TAG)]
interface FormOverviewWarningsInterface
{
    public const string TAG = 'yiggle_hive.admin.overview_warnings';

    /**
     * @return list<OverviewWarning>
     */
    public function warnings(FormInterface $form): array;
}
