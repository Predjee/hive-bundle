<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Install;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * One line in the list of `yiggle:hive:install`, such as another PIM or shop your bridge connects. Autoconfigured
 * services are tagged.
 *
 * @api
 */
#[AutoconfigureTag]
interface InstallChoiceInterface
{
    public function block(): InstallBlock;

    /**
     * What is typed in a script, such as `akeneo` in `--modules=akeneo,shop`.
     */
    public function key(): string;

    /**
     * What the list says, in English like the bundle's other commands.
     */
    public function label(): string;

    /**
     * What it needs under `yiggle_hive` in the site's configuration.
     *
     * @return array<string, mixed>
     */
    public function configuration(): array;

    /**
     * What is left to do by hand, one sentence each.
     *
     * @return list<string>
     */
    public function nextSteps(): array;
}
