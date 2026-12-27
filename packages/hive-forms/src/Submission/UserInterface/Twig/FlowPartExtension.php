<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Twig;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Twig\Environment;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;
use Yiggle\Hive\Submission\UserInterface\Flow\FlowPart;
use Yiggle\Hive\Submission\UserInterface\Flow\FlowPartsInterface;

/**
 * `hive_flow_part(name, variables)`: what another slice shows there, or nothing.
 *
 * @internal
 */
final class FlowPartExtension extends AbstractExtension
{
    /**
     * @param iterable<FlowPartsInterface> $sources
     */
    public function __construct(
        #[AutowireIterator(FlowPartsInterface::class)]
        private readonly iterable $sources = [],
    ) {
    }

    #[\Override]
    public function getFunctions(): array
    {
        return [
            new TwigFunction('hive_flow_part', $this->render(...), [
                'needs_environment' => true,
                'is_safe' => ['html'],
            ]),
        ];
    }

    /**
     * @param array<string, mixed> $variables
     */
    public function render(Environment $twig, string $part, array $variables = []): string
    {
        $part = FlowPart::from($part)->value;
        $html = '';
        foreach ($this->sources as $source) {
            $template = $source->templates()[$part] ?? null;
            $html .= $template === null ? '' : $twig->render($template, $variables);
        }

        return $html;
    }
}
