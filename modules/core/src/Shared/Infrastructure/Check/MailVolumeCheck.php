<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Check;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Shared\Application\Check\CheckResult;
use Yiggle\Hive\Shared\Application\Check\DashboardSetupCheckInterface;
use Yiggle\Hive\Shared\Application\Mail\MailVolumeInterface;

/**
 * Warns before a hosting limit refuses mail, as refused mails wait in the failed queue until someone retries them.
 *
 * @internal
 */
final readonly class MailVolumeCheck implements DashboardSetupCheckInterface
{
    public const string DAILY_LIMIT_PARAMETER = 'yiggle_hive.mail.daily_limit';

    private const string LABEL = 'Mails in the last 24 hours';

    private const int WARNING_PERCENT = 80;

    public function __construct(
        private MailVolumeInterface $volume,
        #[Autowire(param: self::DAILY_LIMIT_PARAMETER)]
        private ?int $dailyLimit = null,
    ) {
    }

    #[\Override]
    public function check(): array
    {
        $sent = $this->volume->lastDay();
        if ($this->dailyLimit === null) {
            return [CheckResult::ok(self::LABEL, \sprintf('%d recipients. No daily limit is set; set yiggle_hive.mail.daily_limit to the limit of your mail host to be warned before it is reached.', $sent))];
        }

        $usage = \sprintf('%d of %d recipients (%d%%)', $sent, $this->dailyLimit, intdiv($sent * 100, $this->dailyLimit));
        $advice = 'send through a transactional mail service (MAILER_DSN or yiggle_hive.mail.transport), or let forms send one summary a day.';
        if ($sent >= $this->dailyLimit) {
            return [CheckResult::error(self::LABEL, $usage . ': the daily limit is reached, so your mail host may refuse mails and they wait in Failed until retried; ' . $advice)];
        }
        if ($sent * 100 >= $this->dailyLimit * self::WARNING_PERCENT) {
            return [CheckResult::warning(self::LABEL, $usage . ': close to the daily limit; ' . $advice)];
        }

        return [CheckResult::ok(self::LABEL, $usage . '.')];
    }
}
