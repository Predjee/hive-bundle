<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\People;

/**
 * The labels editors gave contacts, for a group of everybody with one. By default those are the tags of Sulu's contacts; alias it, as you
 * do with `PeopleInterface`, for another CRM.
 *
 * @api
 */
interface LabelledPeopleInterface
{
    /**
     * @param non-empty-list<string> $labels
     *
     * @return list<string> ids of contacts with one of them
     */
    public function withLabel(array $labels): array;

    /**
     * Beside the labels a contact has. Does nothing for one that is gone.
     *
     * @param non-empty-list<string> $labels
     */
    public function label(string $contactId, array $labels): void;
}
