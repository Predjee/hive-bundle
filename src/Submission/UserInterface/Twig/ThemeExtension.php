<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Twig;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * Every element renders a stable `hive-*` hook class (for the optional stylesheet and the JavaScript), followed by the
 * classes the host configures under `yiggle_hive.theme.classes`; unknown elements only return the configured classes.
 *
 * @internal
 */
final class ThemeExtension extends AbstractExtension
{
    /**
     * @param array<string, string> $classes element => extra classes
     */
    public function __construct(
        private readonly UrlGeneratorInterface $urls,
        #[Autowire(param: 'yiggle_hive.theme.classes')]
        private readonly array $classes = [],
        #[Autowire(param: 'yiggle_hive.theme.heading_level')]
        private readonly int $headingLevel = 2,
        #[Autowire(param: 'yiggle_hive.theme.page_template')]
        private readonly ?string $pageTemplate = null,
    ) {
    }

    #[\Override]
    public function getFunctions(): array
    {
        return [
            new TwigFunction('hive_width_class', $this->widthClass(...)),
            new TwigFunction('hive_heading', fn (int $offset = 0): string => 'h' . min(6, max(1, $this->headingLevel + $offset))),
            new TwigFunction('hive_page_template', fn (): ?string => $this->pageTemplate),
            new TwigFunction('hive_form_attributes', $this->formAttributes(...)),
        ];
    }

    /**
     * Merge it into form_start(form, { attr: … }) in custom variants. Pass `receipt` as `hive_shows_receipt(hiveForm)`:
     * the live receipt is wired only where the form shows one.
     *
     * @param array<string, string> $attr
     * @return array<string, string>
     */
    public function formAttributes(string $formId, array $attr = [], bool $receipt = false): array
    {
        $condition = 'yiggle--hive-bundle--condition';
        $controllers = ['yiggle--hive-bundle--field-validation', $condition];
        $actions = [\sprintf('input->%1$s#refresh change->%1$s#refresh', $condition)];
        $wiring = [];
        if ($receipt) {
            $trigger = 'yiggle--hive-bundle--receipt-trigger';
            array_unshift($controllers, $trigger);
            $actions[] = \sprintf('%2$s:change->%1$s#update hive-repeatable:change->%1$s#update', $trigger, $condition);
            $wiring = [
                'data-' . $trigger . '-url-value' => $this->urls->generate('hive_receipt_preview', [
                    'id' => $formId,
                ]),
                'data-' . $trigger . '-target' => 'form',
            ];
        }

        return [
            ...$attr,
            'data-controller' => trim(implode(' ', $controllers) . ' ' . ($attr['data-controller'] ?? '')),
            ...$wiring,
            'data-action' => trim(implode(' ', $actions) . ' ' . ($attr['data-action'] ?? '')),
        ];
    }

    /**
     * Hook `hive-col-N` plus `classes.width_N`.
     */
    public function widthClass(mixed $width): string
    {
        $columns = is_numeric($width) ? max(1, min(12, (int) $width)) : 12;

        return trim('hive-col-' . $columns . ' ' . ($this->classes['width_' . $columns] ?? ''));
    }
}
