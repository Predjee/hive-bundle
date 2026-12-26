<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Admin\Version;

use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Model\FormVersion;
use Yiggle\Hive\Form\Domain\Repository\FormVersionRepositoryInterface;
use Yiggle\Hive\Shared\Application\Admin\Security\EditorsInterface;

/**
 * @internal
 */
final readonly class FormVersionList
{
    public function __construct(
        private FormVersionRepositoryInterface $versions,
        private EditorsInterface $editors,
    ) {
    }

    /**
     * @return list<array{number: int, publishedAt: ?string, publishedBy: ?string, questions: int, live: bool}> newest first
     */
    public function of(FormInterface $form): array
    {
        $versions = $this->versions->of($form);
        $names = $this->editors->namesOf(array_values(array_unique(array_filter(
            array_map(static fn (FormVersion $version): ?int => $version->getPublishedBy(), $versions),
            is_int(...),
        ))));

        return array_map(static fn (FormVersion $version, int $index): array => [
            'number' => $version->getNumber(),
            'publishedAt' => $version->getPublishedAt()?->format(\DATE_ATOM),
            'publishedBy' => $version->getPublishedBy() === null ? null : $names[$version->getPublishedBy()] ?? null,
            'questions' => \count($version->definition()->fields()),
            'live' => $index === 0 && $form->isPublished(),
        ], $versions, array_keys($versions));
    }
}
