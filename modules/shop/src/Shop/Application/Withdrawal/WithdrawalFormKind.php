<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Withdrawal;

use Yiggle\Hive\Form\Application\Kind\AsFormKind;
use Yiggle\Hive\Form\Application\Kind\FormKindDefaultsInterface;
use Yiggle\Hive\Form\Application\Kind\FormKindMailsInterface;
use Yiggle\Hive\Form\Application\Kind\FormKindNavigation;
use Yiggle\Hive\Form\Application\Kind\FormKindWithScreenInterface;
use Yiggle\Hive\Form\Application\Kind\RequiredStep;
use Yiggle\Hive\Form\Application\Kind\StarterField;
use Yiggle\Hive\Form\Application\Kind\StarterPlacement;
use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;

/**
 * The form a customer withdraws from a purchase with. EU law asks for their name, what the contract is and where the
 * confirmation goes, and for a second step that confirms it; a reason may not be asked for.
 *
 * @internal
 */
#[AsFormKind(self::KEY)]
final readonly class WithdrawalFormKind implements FormKindDefaultsInterface, FormKindMailsInterface, FormKindWithScreenInterface
{
    /**
     * What an editor sets here. A withdrawal of a known order is under *Orders*; one with a number nobody knows only here.
     */
    public const array TABS = ['steps', 'email', 'details', 'submissions'];

    public const string KEY = 'withdrawal';

    private const string PURCHASE = 'purchase';

    private const string CONFIRM = 'confirm';

    private const string WORDS = 'yiggle_hive.shop.withdrawal.';

    #[\Override]
    public function label(): string
    {
        return 'yiggle_hive.shop.withdrawal.navigation';
    }

    #[\Override]
    public function fieldTypes(): ?array
    {
        return null;
    }

    #[\Override]
    public function requiredSteps(): array
    {
        return [
            new RequiredStep(self::PURCHASE, 'Your purchase', self::WORDS . 'step.purchase'),
            new RequiredStep(self::CONFIRM, 'Confirm', self::WORDS . 'step.confirm'),
        ];
    }

    #[\Override]
    public function navigation(): FormKindNavigation
    {
        return new FormKindNavigation($this->label(), inMenu: false, emptyTitle: 'yiggle_hive.shop.withdrawal.empty', emptyText: 'yiggle_hive.shop.withdrawal.empty_next');
    }

    #[\Override]
    public function submitLabel(): string
    {
        return self::WORDS . 'confirm';
    }

    #[\Override]
    public function startOverLabel(): string
    {
        return self::WORDS . 'start_over';
    }

    #[\Override]
    public function successText(): string
    {
        return self::WORDS . 'received';
    }

    #[\Override]
    public function customerMailSubject(): string
    {
        return self::WORDS . 'mail.customer_subject';
    }

    #[\Override]
    public function customerMailText(): ?string
    {
        return null;
    }

    #[\Override]
    public function organisationMailSubject(): string
    {
        return self::WORDS . 'mail.organisation_subject';
    }

    #[\Override]
    public function mailsFromTheStart(): array
    {
        return [];
    }

    #[\Override]
    public function starterFields(): array
    {
        return [
            new StarterField(self::PURCHASE, 'name', CoreFieldType::TEXT, self::WORDS . 'field.name', new StarterPlacement(true)),
            new StarterField(self::PURCHASE, 'order_number', CoreFieldType::TEXT, self::WORDS . 'field.order_number', new StarterPlacement(true, 6)),
            new StarterField(self::PURCHASE, 'email', CoreFieldType::EMAIL, self::WORDS . 'field.email', new StarterPlacement(true, 6)),
            new StarterField(self::PURCHASE, 'products', CoreFieldType::TEXTAREA, self::WORDS . 'field.products'),
            new StarterField(self::CONFIRM, 'explanation', CoreFieldType::CONTENT_BLOCK, self::WORDS . 'field.explanation', config: [
                'showLabel' => true,
            ]),
        ];
    }

    #[\Override]
    public function screenTabs(): array
    {
        return self::TABS;
    }
}
