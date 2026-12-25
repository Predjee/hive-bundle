<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Check;

use Yiggle\Hive\Shared\Application\Check\CheckResult;
use Yiggle\Hive\Shared\Application\Check\SetupCheckInterface;
use Yiggle\Hive\Shop\Application\Checkout\CheckoutFormKind;
use Yiggle\Hive\Shop\Application\Withdrawal\WithdrawalFormKind;
use Yiggle\Hive\Shop\Domain\Repository\ShopFormsInterface;

/**
 * Whether a consumer can withdraw online, which EU law asks of a shop that sells online.
 *
 * @internal
 */
final readonly class WithdrawalCheck implements SetupCheckInterface
{
    private const string LABEL = 'Shop withdrawal';

    public function __construct(
        private ShopFormsInterface $forms,
    ) {
    }

    #[\Override]
    public function check(): array
    {
        if ($this->forms->online(CheckoutFormKind::KEY) === []) {
            return [];
        }

        return [$this->forms->online(WithdrawalFormKind::KEY) === []
            ? CheckResult::warning(self::LABEL, 'No withdrawal form is online, while EU law asks a shop that sells to consumers for one: add one under Sales > Withdrawal and put {{ hive_withdrawal_link() }} in the footer of the site.')
            : CheckResult::ok(self::LABEL, 'A withdrawal form is online. Its link belongs in the footer of the site: {{ hive_withdrawal_link() }}.')];
    }
}
