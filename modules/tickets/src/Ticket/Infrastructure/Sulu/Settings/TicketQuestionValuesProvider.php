<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Infrastructure\Sulu\Settings;

use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Domain\Repository\FormRepositoryInterface;
use Yiggle\Hive\Submission\Application\Entries\CountedEntriesInterface;

/**
 * What there can be a ticket for: a registration, or everybody a question of the form counts.
 *
 * @internal
 */
final readonly class TicketQuestionValuesProvider
{
    public const string REGISTRATION = 'registration';

    public function __construct(
        private FormRepositoryInterface $forms,
        private CountedEntriesInterface $entries,
        private RequestStack $requestStack,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * @return list<array{name: string, title: string}>
     */
    public function getValues(): array
    {
        $values = [[
            'name' => self::REGISTRATION,
            'title' => $this->translator->trans('yiggle_hive.tickets.form.question_registration', [], 'admin'),
        ]];
        $id = $this->requestStack->getMainRequest()?->query->getString('id') ?? '';
        $form = $id === '' ? null : $this->forms->findByUuid($id);
        foreach ($form === null ? [] : $this->entries->questions($form) as $name => $label) {
            $values[] = [
                'name' => $name,
                'title' => $this->translator->trans('yiggle_hive.tickets.form.question_each', [
                    '%question%' => $label,
                ], 'admin'),
            ];
        }

        return $values;
    }
}
