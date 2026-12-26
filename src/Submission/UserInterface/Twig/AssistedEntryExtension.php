<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;
use Yiggle\Hive\Submission\Application\Assisted\AssistedEntryInterface;

/**
 * @internal
 */
final class AssistedEntryExtension extends AbstractExtension
{
    public function __construct(
        private readonly AssistedEntryInterface $entry,
    ) {
    }

    #[\Override]
    public function getFunctions(): array
    {
        return [
            new TwigFunction('hive_fills_in_for_somebody', fn (string $formId): bool => $this->entry->editorOf($formId) !== null),
        ];
    }
}
