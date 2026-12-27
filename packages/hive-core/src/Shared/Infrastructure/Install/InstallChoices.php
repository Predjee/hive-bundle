<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Install;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Yiggle\Hive\Shared\Application\Install\InstallBlock;
use Yiggle\Hive\Shared\Application\Install\InstallChoiceInterface;

/**
 * Every answer there is: the bundle's own and those of the bridges the site has installed.
 *
 * @internal
 */
final readonly class InstallChoices
{
    /**
     * @param iterable<InstallChoiceInterface> $bridges
     */
    public function __construct(
        #[AutowireIterator(InstallChoiceInterface::class)]
        private iterable $bridges = [],
    ) {
    }

    /**
     * @return array<string, InstallChoiceInterface> by key, the bundle's own first
     */
    public function for(InstallBlock $block): array
    {
        $choices = [];
        foreach ([...OwnChoice::all(), ...$this->bridges] as $choice) {
            if ($choice->block() === $block) {
                $choices[$choice->key()] ??= $choice;
            }
        }

        return $choices;
    }

    /**
     * @throws \InvalidArgumentException naming what can be chosen
     */
    public function get(InstallBlock $block, string $key): InstallChoiceInterface
    {
        $choices = $this->for($block);

        return $choices[$key] ?? throw new \InvalidArgumentException(\sprintf('--%s takes %s, not "%s".', $block->value, implode(', ', array_keys($choices)), $key));
    }
}
