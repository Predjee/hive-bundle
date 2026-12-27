<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Admin;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * As typed sections, including whatever other contexts contribute, such as the payment.
 *
 * @internal
 */
final readonly class SubmissionDetailBuilder
{
    private const string DOMAIN = 'admin';

    private const string ADMIN = '/admin/';

    private const string CURRENT_QUESTIONS = 'yiggle_hive.submission.inbox.detail.current_questions';

    /**
     * @param iterable<SubmissionSectionsInterface> $contributors
     */
    public function __construct(
        private SubmissionAnswerDisplay $answers,
        private SubmissionTimeline $timeline,
        private TranslatorInterface $translator,
        private UrlGeneratorInterface $urls,
        #[AutowireIterator(SubmissionSectionsInterface::class)]
        private iterable $contributors = [],
    ) {
    }

    /**
     * @param bool $moneyFirst what was ordered before who ordered it, for an order of products
     * @return array<string, mixed>
     */
    public function build(SubmissionInterface $submission, string $locale, bool $moneyFirst = false): array
    {
        return [
            'id' => $submission->getUuid(),
            'reference' => $submission->getReference(),
            'status' => $this->translator->trans('yiggle_hive.submission.status.' . $submission->getStatus()->value, [], 'yiggle_hive', $locale),
            'handled' => $submission->getHandledAt() !== null,
            'internalNote' => $submission->getInternalNote(),
            'sections' => array_map(
                fn (SubmissionDetailSection $section): array => $section->toArray($this->endpoint(...)),
                $this->sections($submission, $locale, $this->answers->of($submission, $locale), $moneyFirst),
            ),
        ];
    }

    /**
     * @param list<array{title: string, answers: list<array{label: string, value: string, rows?: list<list<array{label: string, value: string}>>}>}> $steps
     *
     * @return list<SubmissionDetailSection>
     */
    private function sections(SubmissionInterface $submission, string $locale, array $steps, bool $moneyFirst): array
    {
        $sections = $steps === [] ? [] : [SubmissionDetailSection::answers($steps)];
        if ($steps !== [] && $submission->isDefinitionReconstructed()) {
            $sections[] = SubmissionDetailSection::notice(NoticeTone::Info, $this->translator->trans(self::CURRENT_QUESTIONS, [], self::DOMAIN, $locale));
        }
        foreach ($this->contributors as $contributor) {
            $sections = [...$sections, ...$contributor->sections($submission, $locale)];
        }
        $sections[] = SubmissionDetailSection::history($this->timeline->of($submission, $locale));

        // usort is stable, so sections of one type keep the core-first, contributor order.
        usort($sections, static fn (SubmissionDetailSection $a, SubmissionDetailSection $b): int => $a->type->position($moneyFirst) <=> $b->type->position($moneyFirst));

        return $sections;
    }

    private function endpoint(SectionAction $action): string
    {
        $path = $this->urls->generate($action->route, $action->parameters, UrlGeneratorInterface::ABSOLUTE_PATH);
        if (! str_starts_with($path, self::ADMIN)) {
            throw new \LogicException(\sprintf('The action "%s" posts to "%s", outside the admin.', $action->key, $path));
        }

        return $path;
    }
}
