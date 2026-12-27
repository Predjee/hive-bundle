<?php

declare(strict_types=1);

namespace Yiggle\Hive\Pricing\Application\Mail;

use Yiggle\Hive\Form\Application\Locale\FormLocaleInterface;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\MailVariablesInterface;
use Yiggle\Hive\Shared\Application\Money\MoneyFormatter;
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

    public function __construct(
        private FormLocaleInterface $locale,
        private MoneyFormatter $money = new MoneyFormatter(),
    ) {
    }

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
        $text = $this->money->format($total->minor, $total->currency, $this->locale->of($form));

        return [
            self::TOTAL => $text,
            'totaal' => $text,
        ];
    }
}
