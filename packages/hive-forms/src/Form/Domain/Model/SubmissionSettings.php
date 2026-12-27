<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Domain\Model;

use Doctrine\ORM\Mapping as ORM;

/**
 * How a form takes and keeps its submissions: its language, the captcha, the summary after sending, follow-up by the
 * editors, whether visitors may go on later and how many months submissions are kept (null: for ever).
 *
 * @api
 */
#[ORM\Embeddable]
final class SubmissionSettings
{
    public const int DEFAULT_RETENTION_MONTHS = 12;

    public function __construct(
        #[ORM\Column(name: 'locale', type: 'string', length: 15, nullable: true)]
        private ?string $locale = null,
        #[ORM\Column(name: 'captcha_enabled', type: 'boolean', options: [
            'default' => false,
        ])]
        private bool $captchaEnabled = false,
        #[ORM\Column(name: 'show_summary', type: 'boolean')]
        private bool $showSummary = false,
        #[ORM\Column(name: 'follow_up', type: 'boolean', options: [
            'default' => false,
        ])]
        private bool $followUp = false,
        #[ORM\Column(name: 'retention_months', type: 'integer', nullable: true)]
        private ?int $retentionMonths = self::DEFAULT_RETENTION_MONTHS,
        #[ORM\Column(name: 'continue_later', type: 'boolean', options: [
            'default' => false,
        ])]
        private bool $continueLater = false,
    ) {
        if ($retentionMonths !== null && $retentionMonths < 0) {
            throw new \InvalidArgumentException('Submissions cannot be kept for less than no time.');
        }
    }

    public function getLocale(): ?string
    {
        return $this->locale;
    }

    public function isCaptchaEnabled(): bool
    {
        return $this->captchaEnabled;
    }

    public function showsSummary(): bool
    {
        return $this->showSummary;
    }

    public function followsUp(): bool
    {
        return $this->followUp;
    }

    public function getRetentionMonths(): ?int
    {
        return $this->retentionMonths;
    }

    /**
     * Whether visitors may stop halfway and go on with a link in a mail.
     */
    public function continuesLater(): bool
    {
        return $this->continueLater;
    }

    public function withLocale(?string $locale): self
    {
        $changed = clone $this;
        $changed->locale = $locale;

        return $changed;
    }

    public function withCaptcha(bool $captchaEnabled): self
    {
        $changed = clone $this;
        $changed->captchaEnabled = $captchaEnabled;

        return $changed;
    }

    public function withSummary(bool $showSummary): self
    {
        $changed = clone $this;
        $changed->showSummary = $showSummary;

        return $changed;
    }

    public function withFollowUp(bool $followUp): self
    {
        $changed = clone $this;
        $changed->followUp = $followUp;

        return $changed;
    }

    public function withContinueLater(bool $continueLater): self
    {
        $changed = clone $this;
        $changed->continueLater = $continueLater;

        return $changed;
    }

    public function withRetentionMonths(?int $retentionMonths): self
    {
        return new self($this->locale, $this->captchaEnabled, $this->showSummary, $this->followUp, $retentionMonths, $this->continueLater);
    }
}
