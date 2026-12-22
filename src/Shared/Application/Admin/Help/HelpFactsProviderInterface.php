<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Admin\Help;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * What a context knows about how a screen relates to the others; one per context, about its own concepts.
 *
 * @internal
 */
#[AutoconfigureTag(self::TAG)]
interface HelpFactsProviderInterface
{
    public const string TAG = 'yiggle_hive.help_facts';

    /**
     * @return list<HelpView>
     */
    public function views(): array;

    /**
     * Facts about a view it did not name are never asked.
     *
     * @return list<HelpFact>
     */
    public function facts(string $view, HelpSubject $subject): array;
}
