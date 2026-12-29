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
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsChoiceCard;
use Yiggle\Hive\Shared\Application\Admin\Settings\SettingsSectionBuilder;
use Yiggle\Hive\Ticket\Application\Message\MakeTicketsOfForm;
use Yiggle\Hive\Ticket\Application\OccasionStart;
use Yiggle\Hive\Ticket\Domain\Model\FormTickets;
use Yiggle\Hive\Ticket\Domain\Model\Kind;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Pattern;
use Yiggle\Hive\Ticket\Domain\Repository\FormTicketsRepositoryInterface;
use Yiggle\Hive\Ticket\Domain\Repository\OccasionRepositoryInterface;

/**
 * Whether a form gives tickets, of which kind and for whom.
 *
 * @internal
 */
final readonly class TicketsSection implements FormSettingsSectionInterface, FormSettingsSummaryInterface
{
    private const string GIVES = 'givesTickets';

    private const string QUESTION = 'ticketQuestion';

    private const string RULE = 'ticketRule';

    private const string WHAT = 'ticketKind';

    private const string LABEL = 'yiggle_hive.tickets.form.';

    public function __construct(
        private FormTicketsRepositoryInterface $tickets,
        private OccasionRepositoryInterface $occasions,
        private OccasionStart $start,
        private MessageBusInterface $bus,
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
        return [self::GIVES, self::WHAT, self::QUESTION, self::RULE];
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
        $section->singleSelect(self::WHAT, self::LABEL . 'kind')
            ->visibleWhen(self::GIVES)
            ->help(self::LABEL . 'kind_info')
            ->defaultValue(TicketKindValuesProvider::NEW_EVENT)
            ->choicesFrom(TicketKindValuesProvider::class);
        $section->field(self::RULE, 'hive_choice_cards', self::LABEL . 'rule')
            ->visibleIf(\sprintf("%s && %s == '%s'", self::GIVES, self::WHAT, TicketKindValuesProvider::NEW_EVENT))
            ->defaultValue(Pattern::Once->value)
            ->cards([
                Pattern::Once->value => new SettingsChoiceCard(self::LABEL . 'rule_once', self::LABEL . 'rule_once_info', 'ticket'),
                Pattern::Daily->value => new SettingsChoiceCard(self::LABEL . 'rule_daily', self::LABEL . 'rule_daily_info', 'calendar'),
                Pattern::Always->value => new SettingsChoiceCard(self::LABEL . 'rule_always', self::LABEL . 'rule_always_info', 'refresh'),
            ]);
        $section->singleSelect(self::QUESTION, self::LABEL . 'question')
            ->visibleWhen(self::GIVES)
            ->help(self::LABEL . 'question_info')
            ->defaultValue(TicketQuestionValuesProvider::REGISTRATION)
            ->choicesFrom(TicketQuestionValuesProvider::class);
    }

    #[\Override]
    public function read(FormInterface $form): array
    {
        $tickets = $this->tickets->ofForm($form->getUuid());

        return [
            self::GIVES => $tickets !== null,
            self::WHAT => $tickets === null ? TicketKindValuesProvider::NEW_EVENT : TicketKindValuesProvider::valueOf($tickets->getOccasion(), $tickets->getKind()),
            self::QUESTION => $tickets?->getQuestion() ?? TicketQuestionValuesProvider::REGISTRATION,
            self::RULE => Pattern::Once->value,
        ];
    }

    #[\Override]
    public function write(FormInterface $form, array $payload): void
    {
        $values = new SettingsPayload($payload);
        $tickets = $this->tickets->ofForm($form->getUuid());
        if ($values->bool(self::GIVES) === false && $tickets !== null) {
            $this->tickets->remove($tickets);
        }
        if ($values->bool(self::GIVES) ?? $tickets !== null) {
            $this->give($form, $tickets, $values);
        }
    }

    #[\Override]
    public function summary(FormInterface $form): ?SettingsSummary
    {
        return $this->tickets->ofForm($form->getUuid()) === null ? null : new SettingsSummary(self::LABEL . 'summary');
    }

    private function give(FormInterface $form, ?FormTickets $tickets, SettingsPayload $values): void
    {
        $before = $tickets === null ? null : [$tickets->getKind(), $tickets->getQuestion()];
        [$occasion, $kind] = $values->has(self::WHAT) || $tickets === null ? $this->chosen($form, $values) : [$tickets->getOccasion(), $tickets->getKind()];
        $tickets ??= $this->tickets->start($form, $occasion);
        $tickets->give($occasion, $kind);
        $question = $values->string(self::QUESTION) ?? '';
        // Nothing chosen says nothing, or everybody but the first would lose their ticket.
        if ($question !== '') {
            $tickets->giveOnePer($question === TicketQuestionValuesProvider::REGISTRATION ? null : $question);
        }
        if ($before !== [$tickets->getKind(), $tickets->getQuestion()]) {
            // Once this is stored: it makes the tickets of those who registered already.
            $this->bus->dispatch(new MakeTicketsOfForm($form->getUuid()), [new DispatchAfterCurrentBusStamp()]);
        }
    }

    /**
     * @return array{Occasion, Kind|null}
     */
    private function chosen(FormInterface $form, SettingsPayload $values): array
    {
        $value = $values->string(self::WHAT) ?? TicketKindValuesProvider::NEW_EVENT;
        $kind = $this->occasions->kind($value);
        $occasion = $kind?->getOccasion() ?? $this->occasions->find(TicketKindValuesProvider::occasionIn($value));
        if ($occasion === null) {
            $occasion = $this->start->make($form->getTitle(), Pattern::tryFrom($values->string(self::RULE) ?? '') ?? Pattern::Once);
            $kind = $occasion->getKinds()[0] ?? null;
        }

        return [$occasion, $kind];
    }
}
