<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Domain\FieldType;

/**
 * The site answers it by itself from a list of known choices. It is there for rules and for the people of the site: the
 * visitor's page, mail and summary leave it out.
 *
 * @internal
 */
interface KnownAnswerFieldTypeInterface extends OptionSourceFieldTypeInterface
{
}
