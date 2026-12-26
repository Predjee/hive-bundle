<?php

declare(strict_types=1);

namespace Yiggle\Hive\Pricing\Application\Mail;

use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\MailVariablesInterface;
use Yiggle\Hive\Shared\Domain\Money\Currency;
use Yiggle\Hive\Shared\Domain\Money\Money;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * `{{totaal}}` in Dutch.
 *
 * @internal
 */
final readonly class TotalMailContextProvider implements MailVariablesInterface
{
    private const string TOTAL = 'total';

    #[\Override]
    public function variableNames(FormInterface $form): array
    {
        return [self::TOTAL];
    }

    #[\Override]
    public function variables(FormInterface $form, SubmissionInterface $submission, ?Money $total): array
    {
        if ($total === null) {
            return [
                self::TOTAL => '',
                'totaal' => '',
            ];
        }
        $currency = Currency::of($total->currency);
        $text = \sprintf('%s %s', $currency->code === 'EUR' ? '€' : $currency->code, number_format((float) $currency->toDecimal($total->minor), $currency->fractionDigits, ',', '.'));

        return [
            self::TOTAL => $text,
            'totaal' => $text,
        ];
    }
}
