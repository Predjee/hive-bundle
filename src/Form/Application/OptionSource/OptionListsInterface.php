<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\OptionSource;

/**
 * A source with many lists to choose from, such as one per product category; registered with {@see AsOptionSource}
 * like a source with one list. The bundle checks every option before use and never stores them; the editor sees them
 * read-only.
 *
 * @api
 */
interface OptionListsInterface
{
    /**
     * What an editor chooses from, by key. Fields store the key, so it must not change.
     *
     * @return array<string, string> text in the admin's language
     */
    public function lists(string $locale): array;

    /**
     * In the order offered; none for a list that is gone. Called at most once per request, list and form.
     *
     * @return list<SourceOption>
     */
    public function options(string $list, OptionRequest $request): array;

    /**
     * Whether its prices include tax; null leaves that to the field.
     */
    public function pricesIncludeTax(): ?bool;
}
