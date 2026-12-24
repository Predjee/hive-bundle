<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Security;

use Yiggle\Hive\Form\Domain\Model\FormInterface;

/**
 * The captcha of a form that asks for one, when the host has a verifier.
 *
 * @internal
 */
final readonly class CaptchaCheck
{
    public function __construct(
        private ?CaptchaVerifierInterface $captcha = null,
    ) {
    }

    /**
     * @return string|null the request field holding the captcha answer, or null when no captcha applies
     */
    public function responseField(FormInterface $form): ?string
    {
        return $this->captcha !== null && $form->getSubmissionSettings()->isCaptchaEnabled() ? $this->captcha->responseField() : null;
    }

    public function passes(FormInterface $form, ?string $token, ?string $clientIp): bool
    {
        if ($this->responseField($form) === null) {
            return true;
        }

        return $token !== null && $this->captcha?->verify($token, $clientIp) === true;
    }
}
