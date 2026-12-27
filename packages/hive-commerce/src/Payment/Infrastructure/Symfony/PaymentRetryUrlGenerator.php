<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Infrastructure\Symfony;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\UriSigner;
use Yiggle\Hive\Form\Application\Locale\FormLocaleInterface;
use Yiggle\Hive\Payment\Application\PaymentRetryUrlGeneratorInterface;
use Yiggle\Hive\Shared\Application\Url\WebsitePathsInterface;
use Yiggle\Hive\Submission\Application\Security\UrlOrigin;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * @internal Mails are sent from a worker without a request, so the host comes from the page the form was filled in on.
 */
final readonly class PaymentRetryUrlGenerator implements PaymentRetryUrlGeneratorInterface
{
    public const string VALIDITY = 'P14D';

    public function __construct(
        private WebsitePathsInterface $paths,
        private FormLocaleInterface $locale,
        #[Autowire(service: 'yiggle_hive.uri_signer')]
        private UriSigner $uriSigner,
    ) {
    }

    public function generate(SubmissionInterface $submission): ?string
    {
        $origin = UrlOrigin::of($submission->getReturnUrl());
        if ($origin === null) {
            return null;
        }

        $path = $this->paths->path('hive_pay', [
            'submission' => $submission->getUuid(),
            '_locale' => $this->locale->of($submission->getForm()),
        ]);

        return $this->uriSigner->sign($origin . $path, new \DateInterval(self::VALIDITY));
    }
}
