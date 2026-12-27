<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Flow;

use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\Request;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Submission\Application\Assisted\AssistedEntryInterface;
use Yiggle\Hive\Submission\Application\Security\CaptchaCheck;
use Yiggle\Hive\Submission\UserInterface\Security\SpamGuard;

/**
 * Every refusal is logged with the visitor's network only.
 *
 * @internal
 */
final readonly class SubmitGate
{
    public function __construct(
        private CaptchaCheck $captcha,
        private ?SpamGuard $spamGuard = null,
        private LoggerInterface $logger = new NullLogger(),
        private ?AssistedEntryInterface $assisted = null,
    ) {
    }

    public function admits(Request $request, string $formId): bool
    {
        if ($this->isAssisted($formId)) {
            return true;
        }
        $this->spamGuard?->observe($request, $formId);
        if ($request->isMethod('POST') && $this->spamGuard?->isLimited($request) === true) {
            $this->logRateLimited($request, $formId);

            return false;
        }

        return true;
    }

    public function verdict(Request $request, FormInterface $form): SubmitVerdict
    {
        $formId = $form->getUuid();
        if ($this->isAssisted($formId)) {
            return SubmitVerdict::Accepted;
        }
        if (! $this->passesCaptcha($request, $form)) {
            $this->logger->warning('Yiggle Hive: captcha failed, submission not processed.', [
                'form' => $formId,
                'network' => self::network($request),
            ]);

            return SubmitVerdict::CaptchaFailed;
        }

        if ($this->isSpam($request, $formId)) {
            return SubmitVerdict::Spam;
        }

        if ($this->spamGuard?->claimCompletion($request) === false) {
            $this->logRateLimited($request, $formId);

            return SubmitVerdict::RateLimited;
        }

        return SubmitVerdict::Accepted;
    }

    /**
     * An editor who takes one call after the other is no bot.
     */
    private function isAssisted(string $formId): bool
    {
        return $this->assisted?->editorOf($formId) !== null;
    }

    private function isSpam(Request $request, string $formId): bool
    {
        $suspicion = $this->spamGuard?->suspicion($request, $formId);
        $this->spamGuard?->forget($request, $formId);
        if ($suspicion === null) {
            return false;
        }
        $this->logger->warning('Yiggle Hive: submission blocked as spam.', [
            'form' => $formId,
            'reason' => $suspicion,
            'network' => self::network($request),
        ]);

        return true;
    }

    private function passesCaptcha(Request $request, FormInterface $form): bool
    {
        $field = $this->captcha->responseField($form);
        $token = $field !== null ? $request->request->get($field) : null;

        return $this->captcha->passes($form, \is_string($token) ? $token : null, $request->getClientIp());
    }

    private function logRateLimited(Request $request, string $formId): void
    {
        $this->logger->warning('Yiggle Hive: rate limit reached, request not processed.', [
            'form' => $formId,
            'network' => self::network($request),
        ]);
    }

    /**
     * Enough to spot abuse from one place, without personal data in the logs.
     */
    private static function network(Request $request): ?string
    {
        $ip = $request->getClientIp();

        return $ip === null ? null : IpUtils::anonymize($ip);
    }
}
