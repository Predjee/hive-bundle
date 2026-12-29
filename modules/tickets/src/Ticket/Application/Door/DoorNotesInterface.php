<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Door;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Something whoever stands at the door has to know about a registration, such as that it is not paid. Autoconfigured services are
 * tagged automatically.
 *
 * @api
 */
#[AutoconfigureTag]
interface DoorNotesInterface
{
    /**
     * @param list<string> $submissionUuids
     *
     * @return array<string, string> a short sentence by submission; leave out those there is nothing to say about
     */
    public function notes(array $submissionUuids, string $locale): array;
}
