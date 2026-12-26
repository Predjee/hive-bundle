<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Controller\Website;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\Cache;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Yiggle\Hive\Form\Application\Locale\FormLocaleInterface;
use Yiggle\Hive\Form\Domain\Repository\FormRepositoryInterface;
use Yiggle\Hive\Submission\Application\Assisted\AssistedStartInterface;
use Yiggle\Hive\Submission\UserInterface\Assisted\AssistedEntry;
use Yiggle\Hive\Submission\UserInterface\Assisted\AssistedEntryLink;

/**
 * Opens a form for an editor who fills it in for somebody else, from a signed link in the admin.
 *
 * @internal
 */
#[AsController]
#[Cache(public: false, noStore: true)]
#[Route(self::PATH . '{id}', name: 'hive_form_entry', methods: ['GET'])]
final readonly class AssistedEntryController
{
    public const string PATH = '/_hive/form-entry/';

    /**
     * @param iterable<AssistedStartInterface> $starts
     */
    public function __construct(
        private AssistedEntryLink $link,
        private AssistedEntry $entry,
        private FormRepositoryInterface $forms,
        private UrlGeneratorInterface $urls,
        private FormLocaleInterface $locale,
        #[AutowireIterator(AssistedStartInterface::class)]
        private iterable $starts = [],
    ) {
    }

    public function __invoke(Request $request, string $id): \Symfony\Component\HttpFoundation\RedirectResponse
    {
        $editor = $this->link->editor($request) ?? throw new NotFoundHttpException();
        $form = $this->forms->findByUuid($id) ?? throw new NotFoundHttpException();
        foreach ($this->starts as $start) {
            $path = $start->pathFor($form, $this->link->locale($request));
            if ($path !== null) {
                return $this->begin($request, [$id, ...$start->formsBeside($form)], $editor, $path);
            }
        }

        return $this->begin($request, [$id], $editor, $this->urls->generate('hive_form', [
            'id' => $id,
            '_locale' => $this->locale->of($form),
        ]));
    }

    /**
     * @param list<string> $formUuids
     */
    private function begin(Request $request, array $formUuids, int $editor, string $path): RedirectResponse
    {
        $this->entry->begin($request, $formUuids, $editor);

        return new RedirectResponse($path, Response::HTTP_SEE_OTHER);
    }
}
