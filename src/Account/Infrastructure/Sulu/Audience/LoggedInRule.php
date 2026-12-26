<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\Infrastructure\Sulu\Audience;

use Sulu\Bundle\AudienceTargetingBundle\Rule\RuleInterface;
use Sulu\Bundle\AudienceTargetingBundle\Rule\Type\SingleSelect;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Account\Application\Customer\CurrentCustomerInterface;

/**
 * For a target group of Sulu: whether the visitor logged in to their account.
 *
 * @internal
 */
final readonly class LoggedInRule implements RuleInterface
{
    public const string ALIAS = 'hive_logged_in';

    private const string YES = 'yes';

    private const string NO = 'no';

    public function __construct(
        private CurrentCustomerInterface $customer,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * @param array<string, mixed> $options
     */
    #[\Override]
    public function evaluate(array $options): bool
    {
        $wanted = $options[self::ALIAS] ?? null;

        return $wanted !== null && $wanted === ($this->customer->get() === null ? self::NO : self::YES);
    }

    #[\Override]
    public function getName(): string
    {
        return $this->translator->trans('yiggle_hive.account.rule.logged_in', [], 'admin');
    }

    #[\Override]
    public function getType(): SingleSelect
    {
        return new SingleSelect(self::ALIAS, [[
            'id' => self::YES,
            'name' => $this->translator->trans('yiggle_hive.account.rule.yes', [], 'admin'),
        ], [
            'id' => self::NO,
            'name' => $this->translator->trans('yiggle_hive.account.rule.no', [], 'admin'),
        ]]);
    }
}
