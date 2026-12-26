<?php

declare(strict_types=1);

namespace Yiggle\Hive\Processing\Application\Queue;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Says what messages on the queue were about, so *Settings > Processing* can name the submission or product beside a failure.
 * Autoconfigured services are tagged automatically.
 *
 * @api
 */
#[AutoconfigureTag]
interface MessageSubjectsInterface
{
    /**
     * @param array<int, object> $messages asked for a whole list at once
     *
     * @return array<int, MessageSubject> by the key of the message; leave out what is not yours
     */
    public function subjects(array $messages, string $locale): array;
}
