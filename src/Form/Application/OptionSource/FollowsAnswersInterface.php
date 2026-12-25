<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\OptionSource;

/**
 * Next to {@see OptionListsInterface}, for options that depend on what the visitor answered in earlier steps, such as a
 * country: {@see OptionRequest::$answers} is only filled for such a source.
 *
 * @api
 */
interface FollowsAnswersInterface
{
}
