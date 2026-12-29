<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Twig;

use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;
use Yiggle\Hive\Form\Application\Brand\FormStylesheet;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Submission\UserInterface\Controller\Website\BrandStylesheetController;

/**
 * `hive_brand(hiveForm)` gives the form's root element its `data-hive-brand` scope and the stylesheet to link, or null
 * for a form that looks as the bundle's stylesheet does.
 *
 * @internal
 */
final class BrandExtension extends AbstractExtension
{
    public function __construct(
        private readonly FormStylesheet $stylesheet,
        private readonly UrlGeneratorInterface $urls,
    ) {
    }

    #[\Override]
    public function getFunctions(): array
    {
        return [
            new TwigFunction('hive_brand', $this->brand(...)),
        ];
    }

    /**
     * @return array{scope: string, url: string, look: string|null}|null `look` is the name in the configuration, for CSS of your own
     */
    public function brand(?FormInterface $form): ?array
    {
        $brand = $form === null ? null : $this->stylesheet->of($form);
        if ($form === null || $brand === null) {
            return null;
        }

        return [
            'scope' => $form->getUuid(),
            'look' => $brand['look'],
            'url' => $this->urls->generate(BrandStylesheetController::ROUTE, [
                'id' => $form->getUuid(),
                BrandStylesheetController::VERSION => $brand['version'],
            ]),
        ];
    }
}
