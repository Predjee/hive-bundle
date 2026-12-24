<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Domain\Model;

use Doctrine\ORM\Mapping as ORM;
use Yiggle\Hive\Shared\Domain\Money\Currency;

/**
 * What a submission costs, in minor units of its currency; no total when it was never priced.
 *
 * @internal
 */
#[ORM\Embeddable]
final class SubmissionPrice
{
    public function __construct(
        #[ORM\Column(name: 'total_amount_cents', type: 'integer', nullable: true)]
        private ?int $totalMinor = null,
        #[ORM\Column(name: 'currency', type: 'string', length: 3, options: [
            'default' => 'EUR',
        ])]
        private string $currency = 'EUR',
    ) {
        if ($totalMinor !== null && $totalMinor < 0) {
            throw new \InvalidArgumentException('A submission cannot cost less than nothing.');
        }
    }

    public static function of(int $totalMinor, string $currency): self
    {
        return new self($totalMinor, strtoupper($currency));
    }

    public function totalMinor(): ?int
    {
        return $this->totalMinor;
    }

    public function currency(): string
    {
        return $this->currency;
    }

    public function totalAsDecimal(): ?string
    {
        return $this->totalMinor === null ? null : Currency::of($this->currency)->toDecimal($this->totalMinor);
    }
}
