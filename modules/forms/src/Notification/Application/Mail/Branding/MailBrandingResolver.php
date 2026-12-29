<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Mail\Branding;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Form\Application\Mail\MailTemplateRegistry;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Repository\FormBrandRepositoryInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\MailLogoUrlResolverInterface;
use Yiggle\Hive\Shared\Application\Brand\BrandResolver;
use Yiggle\Hive\Shared\Domain\Brand\BrandChannel;
use Yiggle\Hive\Shared\Domain\Brand\BrandContext;
use Yiggle\Hive\Shared\Domain\Brand\BrandLogo;

/**
 * @internal The brand of a form's mails, with its footer text and template.
 */
final readonly class MailBrandingResolver implements SiteBrandingInterface
{
    public function __construct(
        private MailTemplateRegistry $templates,
        private BrandResolver $brands,
        private FormBrandRepositoryInterface $formBrands,
        #[Autowire(param: 'yiggle_hive.mail.footer_text')]
        private ?string $footerText = null,
        private ?MailLogoUrlResolverInterface $logoUrls = null,
    ) {
    }

    /**
     * @param string|null $origin scheme and host the mail links to, e.g. "https://example.com"; needed for relative logo URLs
     */
    public function resolve(FormInterface $form, ?string $origin, string $locale): ResolvedMailBranding
    {
        $own = $form->getMailSettings()->getMailBranding();
        $brand = $this->brands->resolve(new BrandContext(
            BrandChannel::Mail,
            formUuid: $form->getUuid(),
            formBrand: $this->formBrands->overridesOf($form),
            look: $this->formBrands->lookOf($form),
        ));

        return new ResolvedMailBranding(
            BrandMailTheme::of($brand),
            $this->absolute($this->logoUrl($brand->logo, $locale), $origin),
            $own->footerText ?? $this->footerText,
            $this->templates->html($own->template),
            $this->templates->text($own->template),
        );
    }

    #[\Override]
    public function ofSite(?string $origin, string $locale): ResolvedMailBranding
    {
        $brand = $this->brands->resolve(new BrandContext(BrandChannel::Mail));

        return new ResolvedMailBranding(
            BrandMailTheme::of($brand),
            $this->absolute($this->logoUrl($brand->logo, $locale), $origin),
            $this->footerText,
            $this->templates->html(null),
            $this->templates->text(null),
        );
    }

    private function logoUrl(?BrandLogo $logo, string $locale): ?string
    {
        if ($logo?->mediaId !== null) {
            return $this->logoUrls?->resolve($logo->mediaId, $locale);
        }

        return $logo?->path;
    }

    private function absolute(?string $url, ?string $origin): ?string
    {
        if ($url === null || $url === '') {
            return null;
        }
        if (preg_match('#^https?://#i', $url) === 1) {
            return $url;
        }

        return $origin !== null && str_starts_with($url, '/') && ! str_starts_with($url, '//') ? $origin . $url : null;
    }
}
