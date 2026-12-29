<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Template;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Questions made for one thing of yours, such as the tickets of an event: a new form with `template` set to the key starts with them. They are in no
 * list; a screen of your own offers them. Autoconfigured services are tagged automatically.
 *
 * @api
 */
#[AutoconfigureTag]
interface FormTemplateSourceInterface
{
    /**
     * @param string $key prefixed by its owner, such as `app.course:42`
     */
    public function template(string $key): ?FormTemplateInterface;
}
