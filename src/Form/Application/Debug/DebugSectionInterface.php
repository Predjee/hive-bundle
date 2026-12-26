<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Debug;

use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Such as payment providers.
 *
 * @internal
 */
#[AutoconfigureTag]
interface DebugSectionInterface
{
    public function render(SymfonyStyle $io): void;
}
