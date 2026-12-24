<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Mail\Help;

use Yiggle\Hive\Form\Application\Admin\FormAdminKeys;
use Yiggle\Hive\Form\Application\Admin\FormAdminPermissions;
use Yiggle\Hive\Form\Application\Locale\FormLocale;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Repository\FormRepositoryInterface;
use Yiggle\Hive\Notification\Application\Mail\Branding\MailBrandingResolver;
use Yiggle\Hive\Shared\Application\Admin\Brand\BrandAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\Help\HelpFact;
use Yiggle\Hive\Shared\Application\Admin\Help\HelpFactsProviderInterface;
use Yiggle\Hive\Shared\Application\Admin\Help\HelpLink;
use Yiggle\Hive\Shared\Application\Admin\Help\HelpSubject;
use Yiggle\Hive\Shared\Application\Admin\Help\HelpTopic;
use Yiggle\Hive\Shared\Application\Admin\Help\HelpView;

/**
 * The colour, logo and footer a form's mails go out with, and where each comes from.
 *
 * @internal
 */
final readonly class MailHelpFacts implements HelpFactsProviderInterface
{
    public const string VIEW = FormAdminKeys::EDIT_VIEW . '.email';

    private const string KEY = 'yiggle_hive.help.facts.mail.';

    public function __construct(
        private FormRepositoryInterface $forms,
        private MailBrandingResolver $branding,
        private FormLocale $locales,
    ) {
    }

    #[\Override]
    public function views(): array
    {
        return [new HelpView(self::VIEW, FormAdminPermissions::SECURITY_CONTEXT, [HelpTopic::Style])];
    }

    #[\Override]
    public function facts(string $view, HelpSubject $subject): array
    {
        $form = $subject->id === null ? null : $this->forms->findByUuid($subject->id);
        if (! $form instanceof FormInterface) {
            return [];
        }

        $mail = $this->branding->resolve($form, null, $this->locales->of($form));
        $color = (string) $mail->theme['primary'];
        $ownFooter = $form->getMailSettings()->getMailBranding()->footerText !== null;

        return [
            HelpFact::of(self::KEY . 'look', [
                'color' => $color,
                'logo' => $mail->logoUrl === null ? 'no' : 'yes',
            ])->withSwatch($color)->withLink(new HelpLink(BrandAdminKeys::VIEW, BrandAdminKeys::SECURITY_CONTEXT, 'yiggle_hive.brand.house_style.open')),
            HelpFact::of(self::KEY . 'footer', [
                'source' => $ownFooter ? 'form' : ($mail->footerText === null ? 'none' : 'website'),
            ]),
        ];
    }
}
