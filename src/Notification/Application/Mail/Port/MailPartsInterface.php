<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Mail\Port;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Shows something of your own in every mail about a submission. The templates get all the mail gets, with what your
 * {@see MailContextProviderInterface} adds, and `s` with the styles; leave out what does not apply. Autoconfigured services are
 * tagged automatically.
 *
 * @api
 */
#[AutoconfigureTag]
interface MailPartsInterface
{
    /**
     * @return array<value-of<MailPlace>, string> a template by place, without its extension: there is a `.html.twig` and a
     *                                            `.txt.twig` of each
     */
    public function templates(): array;
}
