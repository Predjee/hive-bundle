<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Admin\Help;

use Yiggle\Hive\Form\Application\Admin\FormAdminKeys;
use Yiggle\Hive\Form\Application\Admin\FormAdminPermissions;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Repository\FormBrandRepositoryInterface;
use Yiggle\Hive\Form\Domain\Repository\FormRepositoryInterface;
use Yiggle\Hive\Shared\Application\Admin\Brand\BrandAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\Help\HelpFact;
use Yiggle\Hive\Shared\Application\Admin\Help\HelpFactsProviderInterface;
use Yiggle\Hive\Shared\Application\Admin\Help\HelpLink;
use Yiggle\Hive\Shared\Application\Admin\Help\HelpSubject;
use Yiggle\Hive\Shared\Application\Admin\Help\HelpTopic;
use Yiggle\Hive\Shared\Application\Admin\Help\HelpView;
use Yiggle\Hive\Shared\Application\Brand\BrandResolver;
use Yiggle\Hive\Shared\Domain\Brand\BrandChannel;
use Yiggle\Hive\Shared\Domain\Brand\BrandColorRole;
use Yiggle\Hive\Shared\Domain\Brand\BrandContext;

/**
 * Whether a form follows the house style, and how many forms do.
 *
 * @internal
 */
final readonly class FormHelpFacts implements HelpFactsProviderInterface
{
    private const string KEY = 'yiggle_hive.help.facts.form.';

    public function __construct(
        private FormRepositoryInterface $forms,
        private FormBrandRepositoryInterface $brands,
        private BrandResolver $houseStyle,
    ) {
    }

    #[\Override]
    public function views(): array
    {
        return [
            new HelpView(FormAdminKeys::SETTINGS_VIEW, FormAdminPermissions::SECURITY_CONTEXT, [HelpTopic::Style]),
            new HelpView(BrandAdminKeys::VIEW . '.details', BrandAdminKeys::SECURITY_CONTEXT, [HelpTopic::Style]),
        ];
    }

    #[\Override]
    public function facts(string $view, HelpSubject $subject): array
    {
        if ($view !== FormAdminKeys::SETTINGS_VIEW) {
            return [HelpFact::of(self::KEY . 'forms_follow', [
                'forms' => \count($this->forms->findAll()),
                'own' => $this->brands->countWithOwnColor(),
            ])->withLink(new HelpLink(FormAdminKeys::LIST_VIEW, FormAdminPermissions::SECURITY_CONTEXT, 'yiggle_hive.help.open.forms'))];
        }

        $form = $subject->id === null ? null : $this->forms->findByUuid($subject->id);

        return $form instanceof FormInterface ? [$this->colorOf($form)] : [];
    }

    private function colorOf(FormInterface $form): HelpFact
    {
        $overrides = $this->brands->overridesOf($form);
        $own = isset($overrides->colors[BrandColorRole::Primary->value]);
        $color = $this->houseStyle->resolve(new BrandContext(BrandChannel::Form, formUuid: $form->getUuid(), formBrand: $overrides))->colors->get(BrandColorRole::Primary)->hex;

        return HelpFact::of(self::KEY . ($own ? 'own_color' : 'follows_house_style'), [
            'color' => $color,
        ])->withSwatch($color)->withLink(new HelpLink(BrandAdminKeys::VIEW, BrandAdminKeys::SECURITY_CONTEXT, 'yiggle_hive.brand.house_style.open'));
    }
}
