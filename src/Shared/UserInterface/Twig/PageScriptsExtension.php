<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\UserInterface\Twig;

use Twig\Environment;
use Twig\Error\Error;
use Twig\Extension\AbstractExtension;
use Twig\Markup;
use Twig\TwigFunction;

/**
 * `hive_importmap()`: the host's `importmap('app')` on the bundle's own page, so its Stimulus controllers and Turbo run
 * there too; nothing on a host without AssetMapper or without that entry point.
 *
 * @internal
 */
final class PageScriptsExtension extends AbstractExtension
{
    private const string ENTRY_POINT = "{{ importmap('app') }}";

    #[\Override]
    public function getFunctions(): array
    {
        return [new TwigFunction('hive_importmap', $this->importmap(...), [
            'needs_environment' => true,
            'is_safe' => ['html'],
        ])];
    }

    public function importmap(Environment $twig): Markup
    {
        // Symfony answers a lookup of a function it does not have with an error that names the package to install.
        try {
            return new Markup($twig->getFunction('importmap') === null ? '' : $twig->createTemplate(self::ENTRY_POINT)->render(), 'UTF-8');
        } catch (Error) {
            return new Markup('', 'UTF-8');
        }
    }
}
