<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Twig;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;
use Yiggle\Hive\Shared\Domain\WholeNumber;
use Yiggle\Hive\Submission\UserInterface\Preview\ShownForm;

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
        private readonly TranslatorInterface $translator,
        #[Autowire(param: 'yiggle_hive.theme.classes')]
        private readonly array $classes = [],
        private readonly ?RequestStack $requests = null,
    ) {
    }

    #[\Override]
    public function getFunctions(): array
    {
        return [
            new TwigFunction('hive_width_class', $this->widthClass(...)),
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
                    '_locale' => $this->translator->getLocale(),
                    ...$this->requests?->getCurrentRequest()?->attributes->has(ShownForm::class) === true ? [
                        ShownForm::PREVIEW_PARAMETER => 1,
                    ] : [],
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
        $columns = max(1, min(12, WholeNumber::of($width) ?? 12));

        return trim('hive-col-' . $columns . ' ' . ($this->classes['width_' . $columns] ?? ''));
    }
}
