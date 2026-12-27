<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Infrastructure\Mail\Twig;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Twig\Environment;
use Twig\Extension\AbstractExtension;
use Twig\Markup;
use Twig\TwigFunction;
use Yiggle\Hive\Notification\Application\Mail\Port\MailPartsInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\MailPlace;

/**
 * `hive_mail_parts(place, format)`: what other slices and the project show there.
 *
 * @internal
 */
final class MailPartExtension extends AbstractExtension
{
    /**
     * @param iterable<MailPartsInterface> $sources
     */
    public function __construct(
        #[AutowireIterator(MailPartsInterface::class)]
        private readonly iterable $sources = [],
    ) {
    }

    #[\Override]
    public function getFunctions(): array
    {
        return [
            new TwigFunction('hive_mail_parts', $this->render(...), [
                'needs_environment' => true,
                'needs_context' => true,
            ]),
        ];
    }

    /**
     * @param array<string, mixed> $context
     */
    public function render(Environment $twig, array $context, string $place, string $format = 'html'): Markup
    {
        $place = MailPlace::from($place)->value;
        $parts = '';
        foreach ($this->sources as $source) {
            $template = $source->templates()[$place] ?? null;
            $parts .= $template === null ? '' : $twig->render($template . '.' . $format . '.twig', $context);
        }

        // Stays safe when a template keeps it in a variable first.
        return new Markup($parts, 'UTF-8');
    }
}
