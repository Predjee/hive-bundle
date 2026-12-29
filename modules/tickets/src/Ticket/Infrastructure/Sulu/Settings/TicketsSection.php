<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Infrastructure\Sulu\Settings;

use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\DispatchAfterCurrentBusStamp;
use Yiggle\Hive\Form\Application\Admin\Settings\FormSettingsSectionInterface;
use Yiggle\Hive\Form\Application\Admin\Settings\FormSettingsSummaryInterface;
use Yiggle\Hive\Form\Application\Admin\Settings\FormSettingsTab;
use Yiggle\Hive\Form\Application\Admin\Settings\SettingsPayload;
use Yiggle\Hive\Form\Application\Admin\Settings\SettingsSummary;
use Yiggle\Hive\Form\Application\Validation\InvalidFormDefinition;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsChoiceCard;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsSectionBuilder;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Ticket\Application\Message\MakeTicketsOfForm;
use Yiggle\Hive\Ticket\Domain\EntryRule;
use Yiggle\Hive\Ticket\Domain\Model\TicketTerms;
use Yiggle\Hive\Ticket\Domain\Repository\TicketTermsRepositoryInterface;

/**
 * Whether a form gives tickets, for whom, and how often they let somebody in.
 *
 * @internal
 */
final readonly class TicketsSection implements FormSettingsSectionInterface, FormSettingsSummaryInterface
{
    private const string GIVES = 'givesTickets';

    private const string QUESTION = 'ticketQuestion';

    private const string RULE = 'ticketRule';

    private const string FROM = 'ticketsFrom';

    private const string UNTIL = 'ticketsUntil';

    private const string GOAL = 'ticketGoal';

    private const string LABEL = 'yiggle_hive.tickets.form.';

    public function __construct(
        private TicketTermsRepositoryInterface $terms,
        private MessageBusInterface $bus,
        private SiteClock $clock,
    ) {
    }

    #[\Override]
    public static function key(): string
    {
        return 'tickets.terms';
    }

    #[\Override]
    public static function payloadKeys(): array
    {
        return [self::GIVES, self::QUESTION, self::RULE, self::FROM, self::UNTIL, self::GOAL];
    }

    #[\Override]
    public function tab(): string
    {
        return FormSettingsTab::SETTINGS;
    }

    /**
     * After who can register.
     */
    #[\Override]
    public function position(): int
    {
        return 250;
    }

    #[\Override]
    public function isAvailable(): bool
    {
        return true;
    }

    #[\Override]
    public function build(SettingsSectionBuilder $section): void
    {
        $section->title(self::LABEL . 'title')->help(self::LABEL . 'info');
        $section->switch(self::GIVES, self::LABEL . 'gives');
        $section->singleSelect(self::QUESTION, self::LABEL . 'question')
            ->visibleWhen(self::GIVES)
            ->help(self::LABEL . 'question_info')
            ->defaultValue(TicketQuestionValuesProvider::REGISTRATION)
            ->choicesFrom(TicketQuestionValuesProvider::class);
        $section->field(self::RULE, 'hive_choice_cards', self::LABEL . 'rule')
            ->visibleWhen(self::GIVES)
            ->defaultValue(EntryRule::Once->value)
            ->cards([
                EntryRule::Once->value => new SettingsChoiceCard(self::LABEL . 'rule_once', self::LABEL . 'rule_once_info', 'ticket'),
                EntryRule::Daily->value => new SettingsChoiceCard(self::LABEL . 'rule_daily', self::LABEL . 'rule_daily_info', 'calendar'),
                EntryRule::Always->value => new SettingsChoiceCard(self::LABEL . 'rule_always', self::LABEL . 'rule_always_info', 'refresh'),
            ]);
        $section->number(self::GOAL, self::LABEL . 'goal')
            ->visibleIf(\sprintf("%s && %s == '%s'", self::GIVES, self::RULE, EntryRule::Daily->value))
            ->help(self::LABEL . 'goal_info')
            ->param('min', 2);
        $section->dateTime(self::FROM, self::LABEL . 'from')->colspan(6)
            ->visibleWhen(self::GIVES)
            ->help(self::LABEL . 'from_info');
        $section->dateTime(self::UNTIL, self::LABEL . 'until')->colspan(6)
            ->visibleWhen(self::GIVES)
            ->help(self::LABEL . 'until_info');
    }

    #[\Override]
    public function read(FormInterface $form): array
    {
        $terms = $this->terms->ofForm($form->getUuid());

        return [
            self::GIVES => $terms !== null,
            self::QUESTION => $terms?->getQuestion() ?? TicketQuestionValuesProvider::REGISTRATION,
            self::RULE => ($terms?->getRule() ?? EntryRule::Once)->value,
            self::FROM => $this->clock->write($terms?->getValidFrom()),
            self::UNTIL => $this->clock->write($terms?->getValidUntil()),
            self::GOAL => $terms?->getGoal(),
        ];
    }

    #[\Override]
    public function write(FormInterface $form, array $payload): void
    {
        $values = new SettingsPayload($payload);
        $terms = $this->terms->ofForm($form->getUuid());
        if ($values->bool(self::GIVES) === false && $terms !== null) {
            $this->terms->remove($terms);
        }
        if ($values->bool(self::GIVES) ?? $terms !== null) {
            $this->change($terms ?? $this->terms->start($form), $values, $terms === null);
        }
    }

    #[\Override]
    public function summary(FormInterface $form): ?SettingsSummary
    {
        $terms = $this->terms->ofForm($form->getUuid());

        return $terms === null ? null : new SettingsSummary(self::LABEL . 'summary_' . $terms->getRule()->value);
    }

    private function change(TicketTerms $terms, SettingsPayload $values, bool $isNew): void
    {
        $before = $terms->getQuestion();
        if ($values->has(self::QUESTION)) {
            $question = $values->string(self::QUESTION);
            $terms->giveOnePer(\in_array($question, [null, '', TicketQuestionValuesProvider::REGISTRATION], true) ? null : $question);
        }
        $terms->letIn(
            EntryRule::tryFrom($values->string(self::RULE) ?? '') ?? $terms->getRule(),
            $values->has(self::GOAL) ? $values->int(self::GOAL) : $terms->getGoal(),
        );
        try {
            $terms->areValid($this->moment($values, self::FROM, $terms->getValidFrom()), $this->moment($values, self::UNTIL, $terms->getValidUntil()));
        } catch (\InvalidArgumentException) {
            throw InvalidFormDefinition::forSetting(self::UNTIL, self::LABEL . 'until_before_from');
        }
        if ($isNew || $terms->getQuestion() !== $before) {
            // Once these terms are stored: it makes the tickets of those who registered already.
            $this->bus->dispatch(new MakeTicketsOfForm($terms->getForm()->getUuid()), [new DispatchAfterCurrentBusStamp()]);
        }
    }

    private function moment(SettingsPayload $values, string $key, ?\DateTimeImmutable $current): ?\DateTimeImmutable
    {
        return $values->has($key) ? $this->clock->read($values->string($key)) : $current;
    }
}
